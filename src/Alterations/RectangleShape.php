<?php

namespace SergiX44\ImageZen\Alterations;

use Closure;
use RuntimeException;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\Gd;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\Imagick;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsColor;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Rectangle;

class RectangleShape extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'rectangle';

    public function __construct(
        protected int $x1,
        protected int $y1,
        protected int $x2,
        protected int $y2,
        protected ?Closure $callback = null,
    ) {
    }

    public function applyWithGd(Image $image): null
    {
        $rectangle = $this->shape();

        $driver = $image->getDriver();
        if (!($driver instanceof Gd)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }
        $background = $driver->parseColor($rectangle->getBackground());

        imagefilledrectangle($image->getCore(), $this->x1, $this->y1, $this->x2, $this->y2, $background->getInt());

        if ($rectangle->hasBorder()) {
            $color = $driver->parseColor($rectangle->getBorderColor());
            imagesetthickness($image->getCore(), $rectangle->getBorderWidth());
            imagerectangle($image->getCore(), $this->x1, $this->y1, $this->x2, $this->y2, $color->getInt());
        }

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $rectangle = $this->shape();

        $driver = $image->getDriver();
        if (!($driver instanceof Imagick)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }
        $background = $driver->parseColor($rectangle->getBackground());

        $draw = new \ImagickDraw();
        $draw->setFillColor($background->getPixel());

        if ($rectangle->hasBorder()) {
            $draw->setStrokeWidth($rectangle->getBorderWidth());
            $draw->setStrokeColor($driver->parseColor($rectangle->getBorderColor())->getPixel());
        }

        $draw->rectangle($this->x1, $this->y1, $this->x2, $this->y2);

        $image->getCore()->drawImage($draw);

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        $rectangle = $this->shape();
        [$left, $right] = [min($this->x1, $this->x2), max($this->x1, $this->x2)];
        [$top, $bottom] = [min($this->y1, $this->y2), max($this->y1, $this->y2)];

        // as in GD, the fill covers the corner pixels and the border runs through them
        $elements = sprintf(
            '<rect x="%.1F" y="%.1F" width="%d" height="%d" %s/>',
            $left - 0.5,
            $top - 0.5,
            $right - $left + 1,
            $bottom - $top + 1,
            (new VipsColor($rectangle->getBackground()))->toSvg('fill')
        );

        if ($rectangle->hasBorder()) {
            $elements .= sprintf(
                '<rect x="%d" y="%d" width="%d" height="%d" fill="none" %s/>',
                $left,
                $top,
                $right - $left,
                $bottom - $top,
                $this->vipsSvgBorder($rectangle)
            );
        }

        $this->vipsDrawSvg($image, $elements);

        return null;
    }

    private function shape(): Rectangle
    {
        $rectangle = new Rectangle();
        if ($this->callback instanceof Closure) {
            call_user_func($this->callback, $rectangle);
        }

        return $rectangle;
    }
}
