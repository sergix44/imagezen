<?php

namespace SergiX44\ImageZen\Alterations;

use Closure;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Gd\GdEditCore;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class Resize extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use GdEditCore;
    use VipsEditCore;

    public static string $id = 'resize';

    public function __construct(
        protected ?int $width,
        protected ?int $height,
        protected ?Closure $constraints = null
    ) {
    }

    public function applyWithGd(Image $image): null
    {
        $resized = $image->getSize()->resize(
            $this->width,
            $this->height,
            $this->constraints
        );

        $new = $this->gdEdit(
            $image->getCore(),
            0,
            0,
            0,
            0,
            $resized->getWidth(),
            $resized->getHeight(),
            $image->width(),
            $image->height()
        );

        $this->replaceCore($image, $new);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $resized = $image->getSize()->resize(
            $this->width,
            $this->height,
            $this->constraints
        );
        $image->getCore()->scaleImage($resized->getWidth(), $resized->getHeight());

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        $resized = $image->getSize()->resize($this->width, $this->height, $this->constraints);
        $this->replaceCore($image, $this->vipsResize($this->vipsCore($image), $resized->getWidth(), $resized->getHeight()));

        return null;
    }
}
