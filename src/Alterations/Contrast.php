<?php

namespace SergiX44\ImageZen\Alterations;

use InvalidArgumentException;
use Jcupitt\Vips\Image as VipsImage;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class Contrast extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'contrast';
    private int $level;

    public function __construct(int $level)
    {
        if ($level < -100 || $level > 100) {
            throw new InvalidArgumentException('Contrast level must be between -100 and 100');
        }
        $this->level = $level;
    }

    public function applyWithGd(Image $image): null
    {
        imagefilter($image->getCore(), IMG_FILTER_CONTRAST, ($this->level * -1));

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $image->getCore()->sigmoidalContrastImage($this->level > 0, $this->level / 4, 0);

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        // the GD curve: stretch the colours away from the middle grey
        $factor = ((100 + $this->level) / 100) ** 2;

        $this->replaceCore($image, $this->vipsColorBands(
            $this->vipsCore($image),
            fn (VipsImage $colors) => $colors->linear($factor, 127.5 * (1 - $factor))
        ));

        return null;
    }
}
