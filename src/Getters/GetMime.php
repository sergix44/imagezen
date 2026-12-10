<?php

namespace SergiX44\ImageZen\Getters;

use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\Vips;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;

class GetMime extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    public static string $id = 'mime';

    public function applyWithGd(Image $image): string
    {
        return $image->getDriver()->getData()['mime'] ?? Format::PNG->mime();
    }

    public function applyWithImagick(Image $image): string
    {
        return str_ireplace('/x-', '/', $image->getCore()->getImageMimeType());
    }

    public function applyWithVips(Image $image): string
    {
        $core = $image->getCore();

        return $core->typeOf(Vips::MIME_FIELD) !== 0 ? $core->get(Vips::MIME_FIELD) : Format::PNG->mime();
    }
}
