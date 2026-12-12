<?php

namespace SergiX44\ImageZen\Alterations;

use Jcupitt\Vips\Image as VipsImage;
use RuntimeException;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Drivers\Gd\Gd;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\Imagick;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsColor;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class Rotate extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'rotate';

    public function __construct(
        protected float $angle,
        protected Color $background
    ) {
    }

    public function applyWithGd(Image $image): null
    {
        $driver = $image->getDriver();
        if (!($driver instanceof Gd)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }

        $angle = fmod($this->angle, 360);
        $color = $driver->parseColor($this->background);

        $new = imagerotate($image->getCore(), $angle, $color->getInt());

        $this->replaceCore($image, $new);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $driver = $image->getDriver();
        if (!($driver instanceof Imagick)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }

        $angle = fmod($this->angle, 360);

        // rotate image
        $image->getCore()->rotateImage($driver->parseColor($this->background)->getPixel(), ($angle * -1));

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        $angle = fmod(fmod($this->angle, 360) + 360, 360);
        $core = $this->vipsCore($image);

        // libvips turns clockwise, the angle goes counter-clockwise
        $rotated = match ($angle) {
            0.0 => $core,
            90.0 => $core->rot270(),
            180.0 => $core->rot180(),
            270.0 => $core->rot90(),
            default => $this->vipsPremultiplied($core, fn (VipsImage $premultiplied) => $premultiplied->rotate(-$angle, [
                'background' => (new VipsColor($this->background))->getPremultipliedInk(),
            ])),
        };

        $this->replaceCore($image, $rotated);

        return null;
    }
}
