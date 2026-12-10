<?php

namespace SergiX44\ImageZen\Drivers\Vips;

use SergiX44\ImageZen\Image;

interface VipsAlteration
{
    public function applyWithVips(Image $image): mixed;
}
