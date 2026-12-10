<?php

namespace SergiX44\ImageZen\Drivers\Vips;

use Jcupitt\Vips\Image as VipsImage;

/**
 * A text block laid out line by line, in pixels from its top left corner.
 */
final class VipsTextLayout
{
    /**
     * @param int $baseline The distance of the first baseline from the top of the block
     * @param VipsImage $mask The coverage of the text ink, as large as the block
     * @param list<array{int, int, int, int}> $lines The box of each line: left, top, width, height
     */
    public function __construct(
        public readonly int $width,
        public readonly int $height,
        public readonly int $baseline,
        public readonly VipsImage $mask,
        public readonly array $lines,
    ) {
    }
}
