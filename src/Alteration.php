<?php

namespace SergiX44\ImageZen;

use GdImage;
use Imagick;
use Jcupitt\Vips\Image as VipsImage;

abstract class Alteration
{
    public static string $id;

    public static function make(...$args): self
    {
        return new static(...$args);
    }

    protected function replaceCore(Image $image, GdImage|Imagick|VipsImage $new): void
    {
        (function ($new) {
            $this->image = $new;
        })->call($image, $new);
    }
}
