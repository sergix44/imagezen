<?php

namespace SergiX44\ImageZen\Alterations;

use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Draws\Flip as FlipDraw;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Image;

class Flip extends Alteration implements GdAlteration, ImagickAlteration
{
    public static string $id = 'flip';

    public function __construct(protected FlipDraw $mode)
    {
    }

    public function applyWithGd(Image $image): null
    {
        imageflip($image->getCore(), $this->mode === FlipDraw::VERTICAL ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        if ($this->mode === FlipDraw::VERTICAL) {
            $image->getCore()->flipImage();
        } else {
            $image->getCore()->flopImage();
        }

        return null;
    }
}
