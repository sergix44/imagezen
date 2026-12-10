<?php

namespace SergiX44\ImageZen\Drivers\Vips;

use SergiX44\ImageZen\Drivers\ColorDialect;

class VipsColor extends ColorDialect
{
    /**
     * @return array{int, int, int, int} The RGBA bands, alpha included, in the 0-255 range
     */
    public function getInk(): array
    {
        return [$this->color->red, $this->color->green, $this->color->blue, (int) round($this->color->alpha * 255)];
    }

    /**
     * @return array{float, float, float, int} The RGBA bands with the colour multiplied by the alpha
     */
    public function getPremultipliedInk(): array
    {
        $alpha = $this->color->alpha;

        return [$this->color->red * $alpha, $this->color->green * $alpha, $this->color->blue * $alpha, (int) round($alpha * 255)];
    }

    /**
     * @param string $paint The SVG paint property, fill or stroke
     */
    public function toSvg(string $paint): string
    {
        return sprintf(
            '%1$s="rgb(%2$d,%3$d,%4$d)" %1$s-opacity="%5$.3F"',
            $paint,
            $this->color->red,
            $this->color->green,
            $this->color->blue,
            $this->color->alpha
        );
    }
}
