<?php

namespace SergiX44\ImageZen\Drivers\Imagick;

use SergiX44\ImageZen\Draws\Box;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Draws\Text;
use SergiX44\ImageZen\Shapes\Point;

class ImagickText extends Text
{
    public float $kerning = 0.0;

    public function kerning(float $kerning): self
    {
        $this->kerning = $kerning;

        return $this;
    }

    /**
     * The settings that shape the text, shared by measuring and drawing it.
     */
    public function draw(): \ImagickDraw
    {
        $draw = new \ImagickDraw();
        $draw->setTextAntialias(true);
        $draw->setTextEncoding('UTF-8');
        $draw->setFont($this->fontPath);
        $draw->setFontSize($this->size);
        $draw->setTextKerning($this->kerning);

        if ($this->interline !== null) {
            $draw->setTextInterLineSpacing(($this->interline - 1) * $this->getPointSize());
        }

        if ($this->stroke !== null) {
            $draw->setStrokeWidth($this->stroke);
        }

        return $draw;
    }

    /**
     * The box of the whole block: as wide as its longest line, from the ascender of the first line to the descender of
     * the last one.
     */
    public function getBox(): Box
    {
        $metrics = $this->metrics();

        return (new Size((int) round($metrics['textWidth']), (int) round($metrics['textHeight']), new Point()))->getBox();
    }

    /**
     * The distance of the first baseline from the top of the block.
     */
    public function baseline(): int
    {
        return (int) round($this->metrics()['ascender']);
    }

    /**
     * @return array<string, mixed>
     */
    private function metrics(): array
    {
        $imagick = new \Imagick();
        $metrics = $imagick->queryFontMetrics($this->draw(), $this->text);
        $imagick->destroy();

        return $metrics;
    }
}
