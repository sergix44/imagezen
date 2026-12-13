<?php

namespace SergiX44\ImageZen\Draws;

enum Position: string
{
    case TOP = 'top';
    case TOP_MIDDLE = 'top-middle';
    case TOP_LEFT = 'top-left';
    case TOP_RIGHT = 'top-right';
    case CENTER = 'center';
    case CENTER_MIDDLE = 'center-middle';
    case CENTER_LEFT = 'center-left';
    case CENTER_RIGHT = 'center-right';
    case BOTTOM = 'bottom';
    case BOTTOM_MIDDLE = 'bottom-middle';
    case BOTTOM_LEFT = 'bottom-left';
    case BOTTOM_RIGHT = 'bottom-right';
    case LEFT = 'left';
    case RIGHT = 'right';

    /**
     * The point of a text block placed on x, y when text is aligned at this position, as fractions of the block's width
     * and height from its top-left corner. LEFT and RIGHT are the top corners. The lines of the block line up on the
     * same fraction of its width.
     *
     * @return array{float, float}
     */
    public function textAnchor(): array
    {
        return match ($this) {
            self::LEFT, self::TOP_LEFT => [0.0, 0.0],
            self::TOP, self::TOP_MIDDLE => [0.5, 0.0],
            self::RIGHT, self::TOP_RIGHT => [1.0, 0.0],
            self::CENTER_LEFT => [0.0, 0.5],
            self::CENTER, self::CENTER_MIDDLE => [0.5, 0.5],
            self::CENTER_RIGHT => [1.0, 0.5],
            self::BOTTOM_LEFT => [0.0, 1.0],
            self::BOTTOM, self::BOTTOM_MIDDLE => [0.5, 1.0],
            self::BOTTOM_RIGHT => [1.0, 1.0],
        };
    }

    public function toImagickGravity(): int
    {
        return match ($this) {
            self::TOP => \Imagick::GRAVITY_NORTH,
            self::TOP_MIDDLE => \Imagick::GRAVITY_NORTH,
            self::TOP_LEFT => \Imagick::GRAVITY_NORTHWEST,
            self::TOP_RIGHT => \Imagick::GRAVITY_NORTHEAST,
            self::CENTER => \Imagick::GRAVITY_CENTER,
            self::CENTER_MIDDLE => \Imagick::GRAVITY_CENTER,
            self::CENTER_LEFT => \Imagick::GRAVITY_WEST,
            self::CENTER_RIGHT => \Imagick::GRAVITY_EAST,
            self::BOTTOM => \Imagick::GRAVITY_SOUTH,
            self::BOTTOM_MIDDLE => \Imagick::GRAVITY_SOUTH,
            self::BOTTOM_LEFT => \Imagick::GRAVITY_SOUTHWEST,
            self::BOTTOM_RIGHT => \Imagick::GRAVITY_SOUTHEAST,
            self::LEFT => \Imagick::GRAVITY_WEST,
            self::RIGHT => \Imagick::GRAVITY_EAST,
        };
    }
}
