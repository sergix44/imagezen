<?php

namespace SergiX44\ImageZen\Alterations;

use RuntimeException;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Draws\TrimFrom;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Gd\GdEditCore;
use SergiX44\ImageZen\Drivers\Imagick\Imagick;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class Trim extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use GdEditCore;
    use VipsEditCore;

    public static string $id = 'trim';

    protected TrimFrom $base;
    /**
     * @var Position[]
     */
    protected array $borders;
    protected int $tolerance;
    protected int $feather;

    public function __construct(TrimFrom $base, array $borders, int $tolerance, int $feather)
    {
        $this->base = $base;
        $this->borders = $borders;
        $this->tolerance = $tolerance;
        $this->feather = $feather;
    }

    public function applyWithGd(Image $image): null
    {
        [$size, $transparency, $color] = $this->getParams($image);

        $topX = 0;
        $topY = 0;
        $bottomX = $size->width;
        $bottomY = $size->height;

        // search upper part of image for colors to trim away
        if (in_array(Position::TOP, $this->borders, true)) {

            for ($y = 0; $y < $size->height; $y++) {
                for ($x = 0; $x < $size->width; $x++) {

                    $checkColor = $image->pickColor($x, $y);

                    if ($transparency) {
                        $checkColor->red = $color->red;
                        $checkColor->green = $color->green;
                        $checkColor->blue = $color->blue;
                    }

                    if ($color->differs($checkColor, $this->tolerance)) {
                        $topY = max(0, $y - $this->feather);

                        break 2;
                    }

                }
            }

        }

        // search left part of image for colors to trim away
        if (in_array(Position::LEFT, $this->borders, true)) {
            for ($x = 0; $x < $size->width; $x++) {
                for ($y = $topY; $y < $size->height; $y++) {

                    $checkColor = $image->pickColor($x, $y);

                    if ($transparency) {
                        $checkColor->red = $color->red;
                        $checkColor->green = $color->green;
                        $checkColor->blue = $color->blue;
                    }

                    if ($color->differs($checkColor, $this->tolerance)) {
                        $topX = max(0, $x - $this->feather);

                        break 2;
                    }

                }
            }

        }

        // search lower part of image for colors to trim away
        if (in_array(Position::BOTTOM, $this->borders, true)) {

            for ($y = $size->height - 1; $y >= $topY; $y--) {
                for ($x = $topX; $x < $size->width; $x++) {

                    $checkColor = $image->pickColor($x, $y);

                    if ($transparency) {
                        $checkColor->red = $color->red;
                        $checkColor->green = $color->green;
                        $checkColor->blue = $color->blue;
                    }

                    if ($color->differs($checkColor, $this->tolerance)) {
                        $bottomY = min($size->height, $y + 1 + $this->feather);

                        break 2;
                    }

                }
            }

        }

        // search right part of image for colors to trim away
        if (in_array(Position::RIGHT, $this->borders, true)) {

            for ($x = $size->width - 1; $x >= $topX; $x--) {
                for ($y = $topY; $y < $bottomY; $y++) {

                    $checkColor = $image->pickColor($x, $y);

                    if ($transparency) {
                        $checkColor->red = $color->red;
                        $checkColor->green = $color->green;
                        $checkColor->blue = $color->blue;
                    }

                    if ($color->differs($checkColor, $this->tolerance)) {
                        $bottomX = min($size->width, $x + 1 + $this->feather);

                        break 2;
                    }
                }
            }
        }

        $new = $this->gdEdit($image->getCore(), 0, 0, $topX, $topY, ($bottomX - $topX), ($bottomY - $topY), ($bottomX - $topX), ($bottomY - $topY));
        $this->replaceCore($image, $new);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $driver = $image->getDriver();
        if (!($driver instanceof Imagick)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }

        [$size, $transparency, $color] = $this->getParams($image);

        // a border of the base colour makes ImageMagick trim that colour
        $trimmed = clone $image->getCore();
        $trimmed->borderImage($driver->parseColor($color)->getPixel(), 1, 1);

        // ImageMagick 7 matches colours √2 times farther apart than 6 for the same fuzz
        $fuzz = 65850 / 100 * $this->tolerance;
        $trimmed->trimImage($driver->isImageMagick7() ? $fuzz * M_SQRT1_2 : $fuzz);

        // where the content is, without the border
        $page = $trimmed->getImagePage();
        $found = [$page['x'] - 1, $page['y'] - 1, $trimmed->getImageWidth(), $trimmed->getImageHeight()];
        $trimmed->destroy();

        // nothing but background: ImageMagick leaves a pixel outside the image
        if ($found[0] < 0) {
            return null;
        }

        [$left, $top, $width, $height] = $this->keptArea($size, ...$found);
        $image->getCore()->cropImage($width, $height, $left, $top);
        $image->getCore()->setImagePage(0, 0, 0, 0);

        return null;
    }

    /**
     * @param  Image  $image
     * @return array
     */
    public function getParams(Image $image): array
    {
        $size = $image->getSize();
        $x = 0;
        $y = 0;
        $transparency = false;

        // define base color position
        switch ($this->base) {
            case TrimFrom::TRANSPARENT:
                $transparency = true;

                break;

            case TrimFrom::BOTTOM_RIGHT:
                $x = $size->width - 1;
                $y = $size->height - 1;

                break;

            case TrimFrom::TOP_LEFT:
                break;
        }

        // pick base color
        $color = $transparency ? Color::transparent() : $image->pickColor($x, $y);

        return [$size, $transparency, $color];
    }

    public function applyWithVips(Image $image): null
    {
        [$size, $transparency, $color] = $this->getParams($image);
        $core = $this->vipsCore($image);

        // find_trim flattens the alpha away, so transparent borders are searched on the alpha band
        $found = ($transparency ? $core->extract_band(3) : $core)->find_trim([
            'background' => $transparency ? [0] : [$color->red, $color->green, $color->blue],
            'threshold' => $this->tolerance * 2.55,
            'line_art' => true,
        ]);

        // nothing but background
        if ($found['width'] === 0 || $found['height'] === 0) {
            return null;
        }

        [$left, $top, $width, $height] = $this->keptArea($size, $found['left'], $found['top'], $found['width'], $found['height']);
        $this->replaceCore($image, $core->crop($left, $top, $width, $height));

        return null;
    }

    /**
     * The part of the image to keep around the content found at $left, $top: the sides to trim move to the content,
     * plus the feather, the others stay at the edges of the image.
     *
     * @return array{int, int, int, int} Left, top, width and height
     */
    private function keptArea(Size $size, int $left, int $top, int $width, int $height): array
    {
        $trims = fn (Position $side) => in_array($side, $this->borders, true);

        $keptLeft = $trims(Position::LEFT) ? max(0, $left - $this->feather) : 0;
        $keptTop = $trims(Position::TOP) ? max(0, $top - $this->feather) : 0;
        $keptRight = $trims(Position::RIGHT) ? min($size->width, $left + $width + $this->feather) : $size->width;
        $keptBottom = $trims(Position::BOTTOM) ? min($size->height, $top + $height + $this->feather) : $size->height;

        return [$keptLeft, $keptTop, $keptRight - $keptLeft, $keptBottom - $keptTop];
    }
}
