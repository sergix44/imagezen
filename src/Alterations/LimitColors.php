<?php

namespace SergiX44\ImageZen\Alterations;

use Jcupitt\Vips\BandFormat;
use RuntimeException;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Drivers\Gd\Gd;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\Imagick;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\MedianCut;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsColor;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class LimitColors extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'limitColors';

    public function __construct(
        protected int $count,
        protected ?Color $matte = null,
    ) {
    }

    public function applyWithGd(Image $image): null
    {
        $size = $image->getSize();

        // create empty canvas
        $resource = imagecreatetruecolor($size->width, $size->height);

        // define matte
        if ($this->matte === null) {
            $matte = imagecolorallocatealpha($resource, 255, 255, 255, 127);
        } else {
            $driver = $image->getDriver();
            if (!($driver instanceof Gd)) {
                throw new RuntimeException('Invalid driver for this alteration');
            }
            $matte = $driver->parseColor($this->matte)->getInt();
        }

        // fill with matte and copy original image
        imagefill($resource, 0, 0, $matte);

        // set transparency
        imagecolortransparent($resource, $matte);

        // copy original image
        imagecopy($resource, $image->getCore(), 0, 0, 0, 0, $size->width, $size->height);

        if ($this->count <= 256) {
            // decrease colors
            imagetruecolortopalette($resource, true, $this->count);
        }

        $this->replaceCore($image, $resource);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $driver = $image->getDriver();
        if (!($driver instanceof Imagick)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }

        $size = $image->getSize();

        // build 2 color alpha mask from original alpha: only fully transparent pixels stay transparent
        $alpha = clone $image->getCore();
        $alpha->setImageAlphaChannel(\Imagick::ALPHACHANNEL_EXTRACT);
        $alpha->thresholdImage(0);

        if ($this->matte === null) {
            $this->quantize($driver, $image->getCore());
            $image->getCore()->compositeImage($alpha, \Imagick::COMPOSITE_COPYOPACITY, 0, 0);

            return null;
        }

        $matte = $driver->parseColor($this->matte)->getPixel();

        // create matte image
        $canvas = new \Imagick();
        $canvas->newImage($size->width, $size->height, $matte, 'png');

        // lower colors of original and copy to matte
        $this->quantize($driver, $image->getCore());
        $canvas->compositeImage($image->getCore(), \Imagick::COMPOSITE_DEFAULT, 0, 0);

        // copy new alpha to canvas
        $canvas->compositeImage($alpha, \Imagick::COMPOSITE_COPYOPACITY, 0, 0);

        // replace core
        $this->replaceCore($image, $canvas);

        return null;
    }

    private function quantize(Imagick $driver, \Imagick $core): void
    {
        // the extension passes the dither flag through: ImageMagick 6 reads it as a boolean,
        // ImageMagick 7 as a dither method, where false (undefined) still dithers
        $noDither = $driver->isImageMagick7() ? \Imagick::DITHERMETHOD_NO : false;

        $core->quantizeImage($this->count, \Imagick::COLORSPACE_RGB, 0, $noDither, false);
    }

    public function applyWithVips(Image $image): null
    {
        $core = $this->vipsCore($image);

        // only fully transparent pixels stay transparent
        $alpha = $core->extract_band(3)->more(0);

        $colors = $this->matte === null
            ? $core->extract_band(0, ['n' => 3])
            : $core->flatten(['background' => array_slice((new VipsColor($this->matte))->getInk(), 0, 3)]);
        $colors = $colors->cast(BandFormat::UCHAR);

        // as in GD, more colours than a palette holds leave the image as it is
        if ($this->count <= 256) {
            $colors = MedianCut::quantize($colors, max(1, $this->count));
        }

        $this->replaceCore($image, $colors->bandjoin($alpha));

        return null;
    }
}
