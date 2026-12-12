<?php

namespace SergiX44\ImageZen\Getters;

use RuntimeException;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Image;

class GetExif extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    public static string $id = 'exif';

    public function __construct(protected ?string $key = null)
    {
    }

    protected function getExif(Image $image): mixed
    {
        if (!function_exists('exif_read_data')) {
            throw new RuntimeException("Reading Exif data is not supported by this PHP installation.");
        }

        $stream = $image->basePath() ?? $image->stream()->detach();
        $data = @exif_read_data($stream) ?: [];

        return $this->key === null ? $data : $data[$this->key] ?? null;
    }

    public function applyWithGd(Image $image): mixed
    {
        return $this->getExif($image);
    }

    public function applyWithImagick(Image $image): mixed
    {
        return $this->getExif($image);
    }

    public function applyWithVips(Image $image): mixed
    {
        return $this->getExif($image);
    }
}
