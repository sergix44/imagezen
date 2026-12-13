<?php

namespace SergiX44\ImageZen\Alterations;

use GdImage;
use Jcupitt\Vips\BlendMode;
use Jcupitt\Vips\Image as VipsImage;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Gd\GdEditCore;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\Vips;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Point;
use SergiX44\ImageZen\Support\Perspective;

class Distort extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use GdEditCore;
    use VipsEditCore;

    public static string $id = 'distort';

    protected Perspective $perspective;

    public function __construct(
        protected Image $source,
        Point $topLeft,
        Point $topRight,
        Point $bottomRight,
        Point $bottomLeft
    ) {
        $this->perspective = new Perspective($topLeft, $topRight, $bottomRight, $bottomLeft);
    }

    public function applyWithGd(Image $image): null
    {
        $area = $this->perspective->area($image->getSize());
        if ($area === null) {
            return null;
        }
        [$left, $top, $width, $height] = $area;

        $source = $this->source->getCore();
        [$sourceWidth, $sourceHeight] = $this->samplingSize(imagesx($source), imagesy($source));
        if ($sourceWidth !== imagesx($source) || $sourceHeight !== imagesy($source)) {
            $source = $this->gdEdit($source, 0, 0, 0, 0, $sourceWidth, $sourceHeight, imagesx($source), imagesy($source));
        }

        [[$a, $b, $c], [$d, $e, $f], [$g, $h, $i]] = $this->perspective->sampling($sourceWidth, $sourceHeight, $left, $top);

        $layer = $image->getDriver()->newImage($width, $height, Color::transparent());
        imagealphablending($layer, false);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $w = $g * $x + $h * $y + $i;
                // the horizon, outside the corners
                if ($w == 0.0) {
                    continue;
                }

                $color = $this->gdSample($source, ($a * $x + $b * $y + $c) / $w, ($d * $x + $e * $y + $f) / $w);

                if ($color !== null) {
                    imagesetpixel($layer, $x, $y, $color);
                }
            }
        }

        imagealphablending($image->getCore(), true);
        imagecopy($image->getCore(), $layer, $left, $top, 0, 0, $width, $height);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $area = $this->perspective->area($image->getSize());
        if ($area === null) {
            return null;
        }
        [$left, $top, $width, $height] = $area;

        $layer = clone $this->source->getCore();
        $layer->setImageAlphaChannel(\Imagick::ALPHACHANNEL_SET);
        $layer->setImageVirtualPixelMethod(\Imagick::VIRTUALPIXELMETHOD_TRANSPARENT);
        // render only the covered area, in the coordinates of the image
        $layer->setImageArtifact('distort:viewport', "{$width}x{$height}+{$left}+{$top}");
        $layer->distortImage(
            \Imagick::DISTORTION_PERSPECTIVE,
            $this->perspective->controlPoints($layer->getImageWidth(), $layer->getImageHeight()),
            false
        );
        $layer->setImagePage(0, 0, 0, 0);

        $image->getCore()->compositeImage($layer, \Imagick::COMPOSITE_OVER, $left, $top);

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        $area = $this->perspective->area($image->getSize());
        if ($area === null) {
            return null;
        }
        [$left, $top, $width, $height] = $area;

        $source = Vips::normalize($this->source->getCore());
        [$sourceWidth, $sourceHeight] = $this->samplingSize($source->width, $source->height);
        if ($sourceWidth !== $source->width || $sourceHeight !== $source->height) {
            $source = $this->vipsResize($source, $sourceWidth, $sourceHeight);
        }

        // for every pixel of the area, the position to sample in the source
        $homogeneous = VipsImage::xyz($width, $height)
            ->bandjoin_const([1])
            ->recomb(VipsImage::newFromArray($this->perspective->sampling($sourceWidth, $sourceHeight, $left, $top)));
        $w = $homogeneous->extract_band(2);
        // the horizon, where w is 0, is outside the corners: libvips would divide by 0 into the source's first pixel
        $index = $w->equal(0)->ifthenelse([-2, -2], $homogeneous->extract_band(0, ['n' => 2])->divide($w));

        // mapim premultiplies the alpha itself, and the pixels outside the source are transparent
        $layer = $source->mapim($index);

        $this->replaceCore($image, $this->vipsCore($image)->composite2($layer, BlendMode::OVER, ['x' => $left, 'y' => $top]));

        return null;
    }

    /**
     * GD and libvips read the source at one point per pixel, which skips the details of a source larger than the area
     * it lands on: shrinking it first averages them.
     *
     * @return array{int, int}
     */
    private function samplingSize(int $width, int $height): array
    {
        $size = $this->perspective->size();

        return [min($width, $size->width), min($height, $size->height)];
    }

    /**
     * Blend the four pixels around a position, each weighted by its opacity so that transparent pixels do not darken
     * the colour. Pixels outside the source count as transparent, which antialiases the edges.
     */
    private function gdSample(GdImage $source, float $u, float $v): ?int
    {
        $width = imagesx($source);
        $height = imagesy($source);

        if ($u <= -1 || $v <= -1 || $u >= $width || $v >= $height) {
            return null;
        }

        $x0 = (int) floor($u);
        $y0 = (int) floor($v);
        $fx = $u - $x0;
        $fy = $v - $y0;

        $red = $green = $blue = $opacity = 0.0;
        $neighbours = [
            [$x0, $y0, (1 - $fx) * (1 - $fy)],
            [$x0 + 1, $y0, $fx * (1 - $fy)],
            [$x0, $y0 + 1, (1 - $fx) * $fy],
            [$x0 + 1, $y0 + 1, $fx * $fy],
        ];

        foreach ($neighbours as [$x, $y, $weight]) {
            if ($weight <= 0 || $x < 0 || $y < 0 || $x >= $width || $y >= $height) {
                continue;
            }

            $color = imagecolorat($source, $x, $y);
            // GD alpha goes from 0, opaque, to 127, transparent
            $alpha = (127 - (($color >> 24) & 0x7F)) / 127 * $weight;
            $red += (($color >> 16) & 0xFF) * $alpha;
            $green += (($color >> 8) & 0xFF) * $alpha;
            $blue += ($color & 0xFF) * $alpha;
            $opacity += $alpha;
        }

        if ($opacity <= 0) {
            return null;
        }

        return ((127 - (int) round(min($opacity, 1) * 127)) << 24)
            | ((int) round($red / $opacity) << 16)
            | ((int) round($green / $opacity) << 8)
            | (int) round($blue / $opacity);
    }
}
