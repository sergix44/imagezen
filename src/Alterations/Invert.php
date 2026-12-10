<?php

namespace SergiX44\ImageZen\Alterations;

use Jcupitt\Vips\Image as VipsImage;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class Invert extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'invert';

    public function applyWithGd(Image $image): null
    {
        imagefilter($image->getCore(), IMG_FILTER_NEGATE);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $image->getCore()->negateImage(false, \Imagick::CHANNEL_ALL - \Imagick::CHANNEL_ALPHA);

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        $this->replaceCore($image, $this->vipsColorBands(
            $this->vipsCore($image),
            fn (VipsImage $colors) => $colors->invert()
        ));

        return null;
    }
}
