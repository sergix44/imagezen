<?php

namespace SergiX44\ImageZen\Drivers\Vips;

use Jcupitt\Vips\BandFormat;
use Jcupitt\Vips\Image as VipsImage;
use Jcupitt\Vips\Interpretation;

/**
 * Reduces the colours of an image with the median cut algorithm: libvips itself quantises only
 * while saving palette images, and only to a power of two colours.
 */
final class MedianCut
{
    /**
     * Pixels are grouped in cells of 5 bits per channel.
     */
    private const CELLS = 32 * 32 * 32;

    /**
     * @param VipsImage $rgb An 8-bit sRGB image without alpha
     */
    public static function quantize(VipsImage $rgb, int $colours): VipsImage
    {
        $index = $rgb->rshift(3)->recomb(VipsImage::newFromArray([[1024, 32, 1]]))->cast(BandFormat::USHORT);

        // pixel count and colour sum of each cell, keeping the exact colours for the averages
        $counts = unpack('L*', $index->hist_find()->writeToMemory());
        $sums = unpack('d*', $rgb->hist_find_indexed($index)->writeToMemory());

        $cells = [];
        foreach ($counts as $position => $count) {
            if ($count > 0) {
                $cell = $position - 1;
                $sum = 3 * $cell;
                $cells[] = [$sums[$sum + 1] / $count, $sums[$sum + 2] / $count, $sums[$sum + 3] / $count, $count, $cell];
            }
        }

        $lut = array_fill(0, self::CELLS, "\0\0\0");
        foreach (self::cut($cells, $colours) as $box) {
            $colour = pack('C3', ...array_map(fn (float $value) => (int) round($value), self::average($box['cells'])));
            foreach ($box['cells'] as $cell) {
                $lut[$cell[4]] = $colour;
            }
        }

        return $index
            ->maplut(VipsImage::newFromMemory(implode('', $lut), self::CELLS, 1, 3, BandFormat::UCHAR))
            ->copy(['interpretation' => Interpretation::SRGB]);
    }

    /**
     * Keep cutting the box with the most pixels spread over the widest channel range,
     * at its median pixel, until there is a box per colour.
     *
     * @param list<array{float, float, float, int, int}> $cells
     * @return list<array{cells: list<array{float, float, float, int, int}>, channel: int, priority: float}>
     */
    private static function cut(array $cells, int $colours): array
    {
        $boxes = [self::box($cells)];

        while (count($boxes) < $colours) {
            $widest = null;
            foreach ($boxes as $i => $box) {
                if ($box['priority'] > 0 && ($widest === null || $box['priority'] > $boxes[$widest]['priority'])) {
                    $widest = $i;
                }
            }

            // every box holds a single colour
            if ($widest === null) {
                break;
            }

            $channel = $boxes[$widest]['channel'];
            $cells = $boxes[$widest]['cells'];
            usort($cells, fn (array $a, array $b) => $a[$channel] <=> $b[$channel]);

            $half = array_sum(array_column($cells, 3)) / 2;
            $seen = 0;
            $cut = 1;
            foreach ($cells as $i => $cell) {
                $seen += $cell[3];
                if ($seen >= $half) {
                    $cut = min(max($i + 1, 1), count($cells) - 1);

                    break;
                }
            }

            array_splice($boxes, $widest, 1, [
                self::box(array_slice($cells, 0, $cut)),
                self::box(array_slice($cells, $cut)),
            ]);
        }

        return $boxes;
    }

    /**
     * @param list<array{float, float, float, int, int}> $cells
     * @return array{cells: list<array{float, float, float, int, int}>, channel: int, priority: float}
     */
    private static function box(array $cells): array
    {
        $ranges = [];
        foreach ([0, 1, 2] as $channel) {
            $values = array_column($cells, $channel);
            $ranges[$channel] = max($values) - min($values);
        }

        $channel = array_search(max($ranges), $ranges, true);
        $priority = count($cells) > 1 ? $ranges[$channel] * array_sum(array_column($cells, 3)) : 0;

        return ['cells' => $cells, 'channel' => $channel, 'priority' => $priority];
    }

    /**
     * @param list<array{float, float, float, int, int}> $cells
     * @return array{float, float, float}
     */
    private static function average(array $cells): array
    {
        $pixels = array_sum(array_column($cells, 3));
        $colour = [0.0, 0.0, 0.0];

        foreach ($cells as $cell) {
            foreach ([0, 1, 2] as $channel) {
                $colour[$channel] += $cell[$channel] * $cell[3] / $pixels;
            }
        }

        return $colour;
    }
}
