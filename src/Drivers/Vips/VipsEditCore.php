<?php

namespace SergiX44\ImageZen\Drivers\Vips;

use Closure;
use Jcupitt\Vips\BandFormat;
use Jcupitt\Vips\BlendMode;
use Jcupitt\Vips\Image as VipsImage;
use Jcupitt\Vips\Interpretation;
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Shape;

trait VipsEditCore
{
    protected function vipsCore(Image $image): VipsImage
    {
        return Vips::normalize($image->getCore());
    }

    /**
     * Edit the colour bands only, leaving the alpha band untouched.
     *
     * @param Closure(VipsImage): VipsImage $edit
     */
    protected function vipsColorBands(VipsImage $core, Closure $edit): VipsImage
    {
        return $edit($core->extract_band(0, ['n' => 3]))
            ->cast(BandFormat::UCHAR)
            ->bandjoin($core->extract_band(3));
    }

    /**
     * Edit the image with its colours multiplied by the alpha, so that filters which mix
     * neighbouring pixels do not bleed the colour of transparent pixels into visible ones.
     *
     * @param Closure(VipsImage): VipsImage $edit
     */
    protected function vipsPremultiplied(VipsImage $core, Closure $edit): VipsImage
    {
        return $edit($core->premultiply())->unpremultiply()->cast(BandFormat::UCHAR);
    }

    /**
     * Scale the alpha of an image by a coverage mask, where 255 keeps it and 0 clears it.
     */
    protected function vipsMultiplyAlpha(VipsImage $core, VipsImage $coverage): VipsImage
    {
        $alpha = $core->extract_band(3)->multiply($coverage)->linear(1 / 255, 0)->cast(BandFormat::UCHAR);

        return $core->extract_band(0, ['n' => 3])->bandjoin($alpha);
    }

    protected function vipsResize(VipsImage $core, int $width, int $height): VipsImage
    {
        return $this->vipsPremultiplied(
            $core,
            fn (VipsImage $premultiplied) => $premultiplied->resize($width / $core->width, ['vscale' => $height / $core->height])
        );
    }

    /**
     * Turn a coverage mask into a layer of the given colour.
     */
    protected function vipsPaint(VipsImage $mask, Color $color): VipsImage
    {
        [$red, $green, $blue, $alpha] = (new VipsColor($color))->getInk();

        return $mask->newFromImage([$red, $green, $blue])
            ->bandjoin($mask->linear($alpha / 255, 0)->cast(BandFormat::UCHAR))
            ->copy(['interpretation' => Interpretation::SRGB]);
    }

    /**
     * Draw SVG elements over the image, in pixel coordinates.
     */
    protected function vipsDrawSvg(Image $image, string $elements): void
    {
        $core = $this->vipsCore($image);

        // shift by half a pixel so integer coordinates hit pixel centres, as in GD
        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d"><g transform="translate(0.5 0.5)">%s</g></svg>',
            $core->width,
            $core->height,
            $elements
        );

        $this->replaceCore($image, $core->composite2(VipsImage::svgload_buffer($svg), BlendMode::OVER));
    }

    protected function vipsSvgBorder(Shape $shape): string
    {
        if (!$shape->hasBorder()) {
            return 'stroke="none"';
        }

        return sprintf('%s stroke-width="%d"', (new VipsColor($shape->getBorderColor()))->toSvg('stroke'), $shape->getBorderWidth());
    }
}
