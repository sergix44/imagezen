<?php

namespace SergiX44\ImageZen\Drivers\Vips;

/**
 * Pango renders with a font file only when the font description names the family and style
 * stored inside that file, so they are read from the OpenType "name" table.
 */
class FontDescription
{
    private const FAMILY = 1;
    private const SUBFAMILY = 2;
    private const DEFAULT_STYLES = ['regular', 'normal', 'book', 'roman'];

    /** @var array<string, array<int, string>> */
    private static array $names = [];

    public static function for(?string $fontPath, int $size): string
    {
        $names = $fontPath !== null ? self::names($fontPath) : [];
        $family = $names[self::FAMILY] ?? 'sans';
        $style = $names[self::SUBFAMILY] ?? '';

        if (in_array(strtolower($style), self::DEFAULT_STYLES, true)) {
            $style = '';
        }

        // the comma closes the family list, so a family name ending with a style word is kept whole
        return trim("$family, $style")." $size";
    }

    /**
     * @return array<int, string> The names of the font, by name id
     */
    private static function names(string $path): array
    {
        if (array_key_exists($path, self::$names)) {
            return self::$names[$path];
        }

        $data = @file_get_contents($path);
        if ($data === false) {
            return self::$names[$path] = [];
        }

        // a font collection starts with the offsets of its fonts: read the first one
        $font = str_starts_with($data, 'ttcf') ? self::uint32($data, 12) : 0;
        $tables = self::uint16($data, $font + 4);

        for ($i = 0; $i < $tables; $i++) {
            $record = $font + 12 + $i * 16;
            if (substr($data, $record, 4) === 'name') {
                return self::$names[$path] = self::readNameTable($data, self::uint32($data, $record + 8));
            }
        }

        return self::$names[$path] = [];
    }

    /**
     * @return array<int, string>
     */
    private static function readNameTable(string $data, int $table): array
    {
        $count = self::uint16($data, $table + 2);
        $strings = $table + self::uint16($data, $table + 4);

        $names = [];
        $ranks = [];
        for ($i = 0; $i < $count; $i++) {
            $record = $table + 6 + $i * 12;
            $platform = self::uint16($data, $record);
            $language = self::uint16($data, $record + 4);
            $id = self::uint16($data, $record + 6);

            // prefer US English Windows names, then any Unicode one, then the Mac Roman ones
            $rank = match (true) {
                $platform === 3 && $language === 0x409 => 3,
                $platform === 3, $platform === 0 => 2,
                $platform === 1 && $language === 0 => 1,
                default => 0,
            };

            if ($rank === 0 || ($ranks[$id] ?? 0) >= $rank) {
                continue;
            }

            $value = substr($data, $strings + self::uint16($data, $record + 10), self::uint16($data, $record + 8));
            $names[$id] = $platform === 1 ? $value : mb_convert_encoding($value, 'UTF-8', 'UTF-16BE');
            $ranks[$id] = $rank;
        }

        return $names;
    }

    private static function uint16(string $data, int $offset): int
    {
        return strlen($data) >= $offset + 2 ? unpack('n', $data, $offset)[1] : 0;
    }

    private static function uint32(string $data, int $offset): int
    {
        return strlen($data) >= $offset + 4 ? unpack('N', $data, $offset)[1] : 0;
    }
}
