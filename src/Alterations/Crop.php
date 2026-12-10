<?php

namespace SergiX44\ImageZen\Alterations;

use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Gd\GdEditCore;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Point;

class Crop extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use GdEditCore;
    use VipsEditCore;

    public static string $id = 'crop';

    public function __construct(
        protected int $width,
        protected int $height,
        protected ?int $x = null,
        protected ?int $y = null,
    ) {
    }

    public function applyWithGd(Image $image): null
    {
        [$cropped, $position] = $this->area($image);

        $new = $this->gdEdit(
            $image->getCore(),
            0,
            0,
            $position->x,
            $position->y,
            $cropped->width,
            $cropped->height,
            $cropped->width,
            $cropped->height
        );

        $this->replaceCore($image, $new);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        [$cropped, $position] = $this->area($image);

        $image->getCore()->cropImage($cropped->width, $cropped->height, $position->x, $position->y);
        $image->getCore()->setImagePage(0, 0, 0, 0);

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        [$cropped, $position] = $this->area($image);
        $core = $this->vipsCore($image);

        // keep the crop inside the image, as ImageMagick does
        $left = max(0, $position->x);
        $top = max(0, $position->y);
        $right = min($core->width, $position->x + $cropped->width);
        $bottom = min($core->height, $position->y + $cropped->height);

        $this->replaceCore($image, $core->crop($left, $top, $right - $left, $bottom - $top));

        return null;
    }

    /**
     * @return array{Size, Point} The size of the crop and its top left corner
     */
    private function area(Image $image): array
    {
        $cropped = new Size($this->width, $this->height);

        if ($this->x !== null && $this->y !== null) {
            return [$cropped, new Point($this->x, $this->y)];
        }

        return [$cropped, $image->getSize()->align(Position::CENTER)->relativePosition($cropped->align(Position::CENTER))];
    }
}
