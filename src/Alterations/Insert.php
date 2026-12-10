<?php

namespace SergiX44\ImageZen\Alterations;

use Jcupitt\Vips\BlendMode;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\Vips;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Point;

class Insert extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'insert';

    public function __construct(
        protected Image $source,
        protected Position $position,
        protected ?int $x = null,
        protected ?int $y = null
    ) {
    }

    public function applyWithGd(Image $image): null
    {
        $target = $this->target($image);
        $sourceSize = $this->source->getSize();

        // insert image at position
        imagealphablending($image->getCore(), true);
        imagecopy($image->getCore(), $this->source->getCore(), $target->x, $target->y, 0, 0, $sourceSize->width, $sourceSize->height);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $target = $this->target($image);
        $image->getCore()->compositeImage($this->source->getCore(), \Imagick::COMPOSITE_DEFAULT, $target->x, $target->y);

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        $target = $this->target($image);

        $this->replaceCore($image, $this->vipsCore($image)->composite2(
            Vips::normalize($this->source->getCore()),
            BlendMode::OVER,
            ['x' => $target->x, 'y' => $target->y]
        ));

        return null;
    }

    private function target(Image $image): Point
    {
        $imageSize = $image->getSize()->align($this->position, $this->x, $this->y);

        return $imageSize->relativePosition($this->source->getSize()->align($this->position));
    }
}
