<?php

namespace SergiX44\ImageZen;

use InvalidArgumentException;
use SergiX44\ImageZen\Drivers\Driver;
use SergiX44\ImageZen\Drivers\Gd\Gd;
use SergiX44\ImageZen\Drivers\Imagick\Imagick;
use SergiX44\ImageZen\Drivers\Vips\Vips;

enum Backend: string
{
    case GD = Gd::class;
    case IMAGICK = Imagick::class;
    case VIPS = Vips::class;

    public function getDriver(): Driver
    {
        return new ($this->value);
    }

    public static function fromObject(object $image): self
    {
        return match (true) {
            $image instanceof \GdImage => self::GD,
            $image instanceof \Imagick => self::IMAGICK,
            $image instanceof \Jcupitt\Vips\Image => self::VIPS,
            default => throw new InvalidArgumentException('Unable to match backend from image.')
        };
    }

    public function name(): string
    {
        return match ($this) {
            self::GD => 'Gd',
            self::IMAGICK => 'Imagick',
            self::VIPS => 'Vips',
        };
    }
}
