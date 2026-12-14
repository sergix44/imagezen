<?php

namespace SergiX44\ImageZen\Draws;

abstract class Text
{
    public string $text;
    public ?string $fontPath;
    public int $size;
    public Color $color;
    public Position $align;
    public int $angle;
    public ?float $stroke = null;
    public Color $strokeColor;
    public ?Color $background = null;
    public int $shadowX = 0;
    public int $shadowY = 0;
    public ?Color $shadowColor = null;
    public ?float $interline = null;
    public float $baselinePosition = 0.2;
    public bool $wrap = false;
    /** @var array{min: int, max: ?int, step: int}|null */
    public ?array $fit = null;

    /**
     * @internal Set by fitText(): x, y is where the first baseline starts, whatever the alignment and the angle.
     */
    public bool $anchoredAtBaseline = false;

    /**
     * @param string $text
     * @param int $size
     * @param Color|null $color
     * @param string|null $fontPath
     * @param Position $align
     * @param int $angle
     */
    public function __construct(
        string $text,
        int $size = 12,
        ?Color $color = null,
        ?string $fontPath = null,
        Position $align = Position::TOP_LEFT,
        int $angle = 0,
    ) {
        $this->text = $text;
        $this->fontPath = $fontPath ?? __DIR__ . '/../../assets/LiberationSans-Regular.ttf';
        $this->size = $size;
        $this->color = $color ?? Color::black();
        $this->strokeColor = $color ?? Color::white();
        $this->align = $align;
        $this->angle = $angle;
    }

    abstract public function getBox(): Box;

    public function font(?string $font): self
    {
        $this->fontPath = $font;

        return $this;
    }

    public function size(int $size): self
    {
        $this->size = $size;

        return $this;
    }

    public function color(Color $color): self
    {
        $this->color = $color;

        return $this;
    }

    public function align(Position $align): self
    {
        $this->align = $align;

        return $this;
    }

    public function angle(int $angle): self
    {
        $this->angle = $angle;

        return $this;
    }

    public function stroke(float $stroke, ?Color $color = null): self
    {
        $this->stroke = $stroke;
        $this->strokeColor = $color ?? Color::white();

        return $this;
    }

    public function background(?Color $color = null): self
    {
        $this->background = $color ?? Color::white();

        return $this;
    }

    public function shadow(int $x, int $y, ?Color $color = null): self
    {
        $this->shadowX = $x;
        $this->shadowY = $y;
        $this->shadowColor = $color ?? Color::black();

        return $this;
    }

    public function interline(float $interline): self
    {
        $this->interline = $interline;

        return $this;
    }

    /**
     * Where fitText() puts the baseline in each line, as a fraction of the line height measured from its bottom.
     */
    public function baselinePosition(float $position): self
    {
        $this->baselinePosition = $position;

        return $this;
    }

    /**
     * Whether fitText() breaks the lines between words that do not fit the width of the box.
     */
    public function wrap(bool $wrap = true): self
    {
        $this->wrap = $wrap;

        return $this;
    }

    /**
     * The font sizes fitText() picks from: starting from the current size, the largest size, in steps of $step, whose
     * text fits the box, between $min and $max. Without $max the text can grow as long as it fits. Without calling
     * this, fitText() only makes the text smaller, down to 1.
     */
    public function fit(int $min = 1, ?int $max = null, int $step = 1): self
    {
        if ($step < 1 || $min < 1 || ($max !== null && $max < $min)) {
            throw new \InvalidArgumentException('The step and the min size must be at least 1, and max at least min.');
        }

        $this->fit = ['min' => $min, 'max' => $max, 'step' => $step];

        return $this;
    }

    /**
     * Whether x, y is where the first baseline starts, as in GD's imagettftext(): with the default alignment and no
     * angle. Otherwise x, y is the point of the text block the alignment names.
     */
    public function startsAtBaseline(): bool
    {
        return $this->anchoredAtBaseline || ($this->align === Position::TOP_LEFT && $this->angle === 0);
    }

    public function hasShadow(): bool
    {
        return $this->shadowX !== 0 || $this->shadowY !== 0;
    }

    public function hasFont(): bool
    {
        return $this->fontPath !== null && file_exists($this->fontPath);
    }

    public function getPointSize(): int
    {
        return (int) ceil($this->size * 0.75);
    }
}
