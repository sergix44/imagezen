<?php

namespace SergiX44\ImageZen\Alterations;

use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\Vips;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class StripMetadata extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'stripMetadata';

    public function applyWithGd(Image $image): null
    {
        // GD drops the metadata when it loads an image, and its encoders write none
        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $image->getCore()->stripImage();

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        // the fields stay, so orientate() still works: removing them is not enough anyway,
        // since libvips writes a fresh Exif block on save unless it is told to keep nothing
        $core = $this->vipsCore($image)->copy();
        $core->set(Vips::STRIP_METADATA_FIELD, 1);
        $this->replaceCore($image, $core);

        return null;
    }
}
