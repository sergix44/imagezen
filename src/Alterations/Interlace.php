<?php

namespace SergiX44\ImageZen\Alterations;

use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class Interlace extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'interlace';

    public function __construct(protected bool $interlace)
    {
    }

    public function applyWithGd(Image $image): null
    {
        imageinterlace($image->getCore(), $this->interlace);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $image->getCore()->setInterlaceScheme($this->interlace ? \Imagick::INTERLACE_LINE : \Imagick::INTERLACE_NO);

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        // the encoder reads it back, and libvips loaders set it on interlaced images too
        $core = $this->vipsCore($image)->copy();
        $core->set('interlaced', (int) $this->interlace);
        $this->replaceCore($image, $core);

        return null;
    }
}
