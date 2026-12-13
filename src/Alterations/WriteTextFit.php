<?php

namespace SergiX44\ImageZen\Alterations;

use Closure;
use RuntimeException;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Draws\Text;
use SergiX44\ImageZen\Drivers\Gd\Gd;
use SergiX44\ImageZen\Drivers\Gd\GdText;
use SergiX44\ImageZen\Drivers\Imagick\Imagick;
use SergiX44\ImageZen\Drivers\Imagick\ImagickText;
use SergiX44\ImageZen\Drivers\Vips\VipsText;
use SergiX44\ImageZen\Image;

class WriteTextFit extends AbstractText
{
    public static string $id = 'fitText';

    public function __construct(
        protected string $text,
        protected Size $size,
        protected ?Closure $callback = null
    ) {
    }

    public function applyWithGd(Image $image): mixed
    {
        $text = new GdText($this->text);
        if ($this->callback instanceof Closure) {
            call_user_func($this->callback, $text);
        }

        $driver = $image->getDriver();
        if (!($driver instanceof Gd)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }

        $this->shrink($text);

        $this->writeWithGd(
            $image,
            $text,
            $driver,
            $this->size->pivot->x + 1,
            $this->size->pivot->y + $text->getPointSize() + 1,
        );

        return null;
    }

    public function applyWithImagick(Image $image): mixed
    {
        $text = new ImagickText($this->text);
        if ($this->callback instanceof Closure) {
            call_user_func($this->callback, $text);
        }

        $driver = $image->getDriver();
        if (!($driver instanceof Imagick)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }

        $this->shrink($text);

        // the text starts from the baseline, put the top of the box on the pivot
        $this->writeWithImagick(
            $image,
            $text,
            $driver,
            $this->size->pivot->x,
            $this->size->pivot->y + $text->baseline(),
        );

        return null;
    }

    public function applyWithVips(Image $image): mixed
    {
        $text = new VipsText($this->text);
        if ($this->callback instanceof Closure) {
            call_user_func($this->callback, $text);
        }

        $this->shrink($text);

        // the text starts from the baseline, put the top of the box on the pivot
        $this->writeWithVips(
            $image,
            $text,
            $this->size->pivot->x,
            $this->size->pivot->y + $text->layout()->baseline,
        );

        return null;
    }

    /**
     * Lower the font size until the text fits the size, down to 1.
     */
    private function shrink(Text $text): void
    {
        while ($text->size > 1 && !$text->getBox()->getSize()->fitsInto($this->size)) {
            $text->size($text->size - 1);
        }
    }
}
