<?php

namespace SergiX44\ImageZen\Getters;

use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Image;

class GetMetadata extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    public static string $id = 'metadata';

    private const XMP_START = '<x:xmpmeta';

    private const XMP_END = '</x:xmpmeta>';

    /**
     * @return array{exif: array, iptc: array, xmp: string|null}
     */
    private function getMetadata(Image $image): array
    {
        return [
            'exif' => $image->exif(),
            'iptc' => $image->iptc(),
            'xmp' => $this->getXmp($image),
        ];
    }

    /**
     * Every format stores the XMP packet as plain XML (a JPEG APP1 segment, a PNG iTXt chunk, a WebP or HEIF box,
     * a TIFF tag...), so it can be found in the file bytes without parsing the container.
     */
    private function getXmp(Image $image): ?string
    {
        if ($image->basePath() === null) {
            return null;
        }

        $data = file_get_contents($image->basePath());
        $start = strpos($data, self::XMP_START);
        $end = $start !== false ? strpos($data, self::XMP_END, $start) : false;

        if ($end === false) {
            return null;
        }

        return substr($data, $start, $end + strlen(self::XMP_END) - $start);
    }

    public function applyWithGd(Image $image): array
    {
        return $this->getMetadata($image);
    }

    public function applyWithImagick(Image $image): array
    {
        return $this->getMetadata($image);
    }

    public function applyWithVips(Image $image): array
    {
        return $this->getMetadata($image);
    }
}
