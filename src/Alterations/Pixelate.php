<?php

namespace SergiX44\ImageZen\Alterations;

use Jcupitt\Vips\Extend;
use Jcupitt\Vips\Image as VipsImage;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class Pixelate extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'pixelate';

    public function __construct(
        protected int $size
    ) {
    }

    public function applyWithGd(Image $image): null
    {
        imagefilter($image->getCore(), IMG_FILTER_PIXELATE, $this->size, true);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $size = $image->getSize();

        $image->getCore()->scaleImage(
            max(1, round($size->width / $this->size)),
            max(1, round($size->height / $this->size))
        );
        $image->getCore()->scaleImage($size->width, $size->height);

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        $core = $this->vipsCore($image);
        $width = min(max(1, $this->size), $core->width);
        $height = min(max(1, $this->size), $core->height);

        // average each block into one pixel, then blow the pixel up to the block size
        $this->replaceCore($image, $this->vipsPremultiplied($core, fn (VipsImage $premultiplied) => $premultiplied
            ->shrink($width, $height)
            ->zoom($width, $height)
            ->embed(0, 0, $core->width, $core->height, ['extend' => Extend::COPY])));

        return null;
    }
}
