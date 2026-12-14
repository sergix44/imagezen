<?php

namespace SergiX44\ImageZen\Alterations;

use Closure;
use RuntimeException;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Draws\Text;
use SergiX44\ImageZen\Drivers\Gd\Gd;
use SergiX44\ImageZen\Drivers\Gd\GdText;
use SergiX44\ImageZen\Drivers\Imagick\Imagick;
use SergiX44\ImageZen\Drivers\Imagick\ImagickText;
use SergiX44\ImageZen\Drivers\Vips\VipsText;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Polygon;
use SergiX44\ImageZen\Shapes\Rectangle;

/**
 * Text laid out in a box line by line, with the font size that fits the box: every line is interline times the font
 * size tall, with its baseline at baselinePosition of the line height from the bottom. The block of lines and each
 * line in it are aligned in the box as the alignment of the text says.
 */
class WriteTextFit extends AbstractText
{
    public static string $id = 'fitText';

    public function __construct(
        protected string $text,
        protected Size $size,
        protected ?Closure $callback = null
    ) {
    }

    public function applyWithGd(Image $image): null
    {
        $text = new GdText($this->text);
        if ($this->callback instanceof Closure) {
            call_user_func($this->callback, $text);
        }

        $driver = $image->getDriver();
        if (!($driver instanceof Gd)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }

        $this->draw($image, $text, fn (GdText $line, int $x, int $y) => $this->writeWithGd($image, $line, $driver, $x, $y));

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $text = new ImagickText($this->text);
        if ($this->callback instanceof Closure) {
            call_user_func($this->callback, $text);
        }

        $driver = $image->getDriver();
        if (!($driver instanceof Imagick)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }

        $this->draw($image, $text, fn (ImagickText $line, int $x, int $y) => $this->writeWithImagick($image, $line, $driver, $x, $y));

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        $text = new VipsText($this->text);
        if ($this->callback instanceof Closure) {
            call_user_func($this->callback, $text);
        }

        $this->draw($image, $text, fn (VipsText $line, int $x, int $y) => $this->writeWithVips($image, $line, $x, $y));

        return null;
    }

    /**
     * @param Closure(Text, int, int): void $write Writes one line with its baseline starting at x, y
     */
    private function draw(Image $image, Text $text, Closure $write): void
    {
        // GD's internal fonts have a single size: fitting the font size would only shrink the lines into each other
        $internalFont = $text instanceof GdText && !$text->hasFont();
        if (!$internalFont) {
            $text->size($this->fitSize($text));
        }

        [$lines, $widths] = $this->lines($text);
        $lineHeight = $this->lineHeight($text) * ($internalFont ? $text->getInternalFontHeight() : $text->size);
        [$alignX, $alignY] = $text->align->textAnchor();
        $boxX = $this->size->pivot->x;
        $top = $this->size->pivot->y + ($this->size->getHeight() - count($lines) * $lineHeight) * $alignY;

        // GD's internal fonts are drawn from the top of the line, not from the baseline
        $fromTop = $internalFont;

        $placed = [];
        foreach ($lines as $n => $line) {
            $lineTop = $top + $n * $lineHeight;
            $placed[] = [
                $line,
                $widths[$n],
                (int) round($boxX + ($this->size->getWidth() - $widths[$n]) * $alignX),
                $lineTop,
                (int) round($fromTop ? $lineTop : $lineTop + $lineHeight * (1 - $text->baselinePosition)),
            ];
        }

        if ($text->background !== null) {
            $radians = deg2rad($text->angle);
            [$cos, $sin] = [cos($radians), sin($radians)];

            foreach ($placed as [$line, $width, $x, $lineTop, $y]) {
                if (trim($line) === '') {
                    continue;
                }

                if ($text->angle === 0) {
                    $image->rectangle(
                        $x,
                        (int) round($lineTop),
                        $x + $width,
                        (int) round($lineTop + $lineHeight),
                        fn (Rectangle $r) => $r->background($text->background)->border(0)
                    );

                    continue;
                }

                // the line turns around the start of its baseline, at x, y: so does its background
                $points = [];
                foreach ([[0, $lineTop], [$width, $lineTop], [$width, $lineTop + $lineHeight], [0, $lineTop + $lineHeight]] as [$cornerX, $cornerY]) {
                    $cornerY -= $y;
                    // counter-clockwise, with the y axis pointing down
                    $points[] = (int) round($x + $cornerX * $cos + $cornerY * $sin);
                    $points[] = (int) round($y - $cornerX * $sin + $cornerY * $cos);
                }
                $image->polygon($points, fn (Polygon $polygon) => $polygon->background($text->background)->border(0));
            }
        }

        // the shadow goes under the stroke of every line
        $passes = [];
        if ($text->hasShadow()) {
            $shadow = $this->lineStyle($text);
            $shadow->color($text->shadowColor);
            $shadow->stroke = null;
            $passes[] = [$shadow, $text->shadowX, $text->shadowY];
        }
        $passes[] = [$this->lineStyle($text), 0, 0];

        foreach ($passes as [$style, $offsetX, $offsetY]) {
            foreach ($placed as [$line, , $x, , $y]) {
                if (trim($line) === '') {
                    continue;
                }
                $lineText = clone $style;
                $lineText->text = $line;
                $write($lineText, $x + $offsetX, $y + $offsetY);
            }
        }
    }

    /**
     * The text style of a single line: the shadow and the background are drawn by the box.
     */
    private function lineStyle(Text $text): Text
    {
        $style = clone $text;
        $style->background = null;
        $style->shadowX = 0;
        $style->shadowY = 0;
        $style->interline = null;
        // the box already placed the line: it starts from x on the baseline
        $style->align(Position::TOP_LEFT);
        $style->anchoredAtBaseline = true;

        return $style;
    }

    /**
     * The lines of the text, broken on newlines and, when wrapping, between words, with their widths.
     *
     * @return array{list<string>, list<int>}
     */
    private function lines(Text $text): array
    {
        $boxWidth = $this->size->getWidth();
        $lines = [];
        foreach (preg_split('/\r\n?|\n/', $text->text) as $paragraph) {
            if (!$text->wrap) {
                $lines[] = $paragraph;

                continue;
            }

            // a word wider than the box stays on its own line, overflowing it
            $words = explode(' ', $paragraph);
            $line = array_shift($words);
            foreach ($words as $word) {
                if ($this->width($text, "$line $word") > $boxWidth) {
                    $lines[] = $line;
                    $line = $word;
                } else {
                    $line .= " $word";
                }
            }
            $lines[] = $line;
        }

        return [$lines, array_map(fn (string $line) => $this->width($text, $line), $lines)];
    }

    private function width(Text $text, string $line): int
    {
        if ($line === '') {
            return 0;
        }

        $probe = clone $text;
        $probe->text = $line;
        $probe->angle = 0;
        $probe->interline = null;

        return max(0, $probe->getBox()->getSize()->width);
    }

    /**
     * The height of a line as a multiple of the font size, as gd-text unless the interline is set.
     */
    private function lineHeight(Text $text): float
    {
        return $text->interline ?? 1.25;
    }

    private function fits(Text $text, int $size): bool
    {
        $probe = clone $text;
        $probe->size($size);
        [$lines, $widths] = $this->lines($probe);

        return max($widths) <= $this->size->getWidth()
            && count($lines) * $this->lineHeight($probe) * $size <= $this->size->getHeight();
    }

    /**
     * The largest size, in steps from the current one, whose text fits the box, between the min and the max.
     */
    private function fitSize(Text $text): int
    {
        // by default the text only gets smaller, from its size down to 1
        ['min' => $min, 'max' => $max, 'step' => $step] = $text->fit ?? ['min' => 1, 'max' => $text->size, 'step' => 1];
        $size = max($min, $max === null ? $text->size : min($max, $text->size));

        if ($this->fits($text, $size)) {
            while (($max === null || $size + $step <= $max) && $this->fits($text, $size + $step)) {
                $size += $step;
            }

            return $size;
        }

        while ($size - $step >= $min && !$this->fits($text, $size)) {
            $size -= $step;
        }

        return $size;
    }
}
