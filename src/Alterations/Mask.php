<?php

namespace SergiX44\ImageZen\Alterations;

use Jcupitt\Vips\Interpretation;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\Vips;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class Mask extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'mask';

    public function __construct(
        protected Image $source,
        protected bool $withAlpha
    ) {
    }

    public function applyWithGd(Image $image): null
    {
        $size = $image->getSize();
        $canvas = $image->getDriver()->newImage($size->width, $size->height, Color::transparent());
        $mask = $this->getMask($size);

        imagealphablending($canvas, false);

        if (!$this->withAlpha) {
            // mask from greyscale image
            imagefilter($mask->getCore(), IMG_FILTER_GRAYSCALE);
        }

        // Perform pixel-based alpha map application
        for ($x = 0; $x < $size->width; $x++) {
            for ($y = 0; $y < $size->height; $y++) {
                $alpha = imagecolorsforindex($mask->getCore(), imagecolorat($mask->getCore(), $x, $y));
                $color = imagecolorsforindex($image->getCore(), imagecolorat($image->getCore(), $x, $y));

                if ($this->withAlpha) {
                    $alpha = $alpha['alpha'];
                } else {
                    $alpha = 127 - floor($alpha['red'] / 2);
                }

                if ($color['alpha'] > $alpha) {
                    $alpha = $color['alpha'];
                }

                if ($alpha === 127) {
                    $color['red'] = 0;
                    $color['blue'] = 0;
                    $color['green'] = 0;
                }

                imagesetpixel($canvas, $x, $y, imagecolorallocatealpha($canvas, $color['red'], $color['green'], $color['blue'], $alpha));
            }
        }

        $this->replaceCore($image, $canvas);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $mask = $this->getMask($image->getSize());

        $image->getCore()->setImageMatte(true);

        if ($this->withAlpha) {
            $image->getCore()->compositeImage($mask->getCore(), \Imagick::COMPOSITE_DSTIN, 0, 0);

            return null;
        }

        // alpha channel of the original as a greyscale image
        $alpha = clone $image->getCore();
        $alpha->setImageAlphaChannel(\Imagick::ALPHACHANNEL_EXTRACT);

        // red channel of the mask as a greyscale image
        $maskAlpha = clone $mask->getCore();
        $maskAlpha->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
        $maskAlpha->separateImageChannel(\Imagick::CHANNEL_RED);

        // combine both alphas from original and mask
        $alpha->compositeImage($maskAlpha, \Imagick::COMPOSITE_MULTIPLY, 0, 0);

        // use the combination as the alpha channel of the image
        $image->getCore()->compositeImage($alpha, \Imagick::COMPOSITE_COPYOPACITY, 0, 0);

        return null;
    }

    /**
     * @param  Size  $size
     * @return Image
     */
    private function getMask(Size $size): Image
    {
        // build mask image from source
        $mask = $this->source;
        $maskSize = $mask->getSize();

        // resize mask to size of current image (if necessary)
        if (!$maskSize->equals($size)) {
            $mask->resize($size->width, $size->height);
        }

        return $mask;
    }

    public function applyWithVips(Image $image): null
    {
        $mask = Vips::normalize($this->getMask($image->getSize())->getCore());

        // the transparency of the mask, or its brightness
        $coverage = $this->withAlpha
            ? $mask->extract_band(3)
            : $mask->extract_band(0, ['n' => 3])->colourspace(Interpretation::B_W);

        $this->replaceCore($image, $this->vipsMultiplyAlpha($this->vipsCore($image), $coverage));

        return null;
    }
}
