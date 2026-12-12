<?php

namespace SergiX44\ImageZen\Support;

class Common
{
    public static function mapRange(int $value, int $fromMin, int $fromMax, int $toMin, int $toMax): int
    {
        $value = min(max($value, $fromMin), $fromMax);
        $fromRange = $fromMax - $fromMin;
        $toRange = $toMax - $toMin;
        $scaledValue = ($value - $fromMin) / $fromRange;

        return $toMin + round($scaledValue * $toRange);
    }

    /**
     * Whether the string is the path of an existing file, rather than a URL, a data URI or image bytes.
     */
    public static function isLocalFile(string $source): bool
    {
        // file_exists() throws on null bytes, which binary image data usually contains
        return !str_contains($source, "\0") && file_exists($source);
    }
}
