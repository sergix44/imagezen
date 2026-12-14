<?php

namespace SergiX44\ImageZen\Drivers\Vips;

use finfo;
use GuzzleHttp\Psr7\Utils;
use Jcupitt\Vips\BandFormat;
use Jcupitt\Vips\Config;
use Jcupitt\Vips\Exception as VipsException;
use Jcupitt\Vips\ForeignHeifCompression;
use Jcupitt\Vips\ForeignKeep;
use Jcupitt\Vips\Image as VipsImage;
use Jcupitt\Vips\Interpretation;
use Jcupitt\Vips\VipsOperation;
use Psr\Http\Message\StreamInterface;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Drivers\DecodeDataUriImage;
use SergiX44\ImageZen\Drivers\Driver;
use SergiX44\ImageZen\Exceptions\AlterationNotImplementedException;
use SergiX44\ImageZen\Exceptions\CannotLoadImageException;
use SergiX44\ImageZen\Exceptions\FormatNotSupportedException;
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Support\Common;

class Vips implements Driver
{
    use DecodeDataUriImage;

    /**
     * Metadata field holding the mime type sniffed when the image was loaded.
     */
    public const MIME_FIELD = 'imagezen-mime';

    /**
     * Metadata field set by stripMetadata(): the encoder then writes no metadata.
     */
    public const STRIP_METADATA_FIELD = 'imagezen-strip-metadata';

    public function isAvailable(): bool
    {
        if (!extension_loaded('ffi') || !class_exists(VipsImage::class)) {
            return false;
        }

        try {
            Config::version();
        } catch (VipsException|\FFI\Exception) {
            return false;
        }

        return true;
    }

    /**
     * @throws AlterationNotImplementedException
     */
    public function apply(Alteration $alteration, Image $image): mixed
    {
        if (!$alteration instanceof VipsAlteration) {
            throw new AlterationNotImplementedException($alteration::$id);
        }

        return $alteration->applyWithVips($image);
    }

    /**
     * @throws CannotLoadImageException
     */
    public function loadImageFrom(string $path): VipsImage
    {
        // libvips decodes lazily: reading from memory lets the image be saved over its own source file
        if (Common::isLocalFile($path) || filter_var($path, FILTER_VALIDATE_URL) !== false) {
            $data = file_get_contents($path);
        } else {
            $data = $this->decodeDataUriImage($path);
        }

        try {
            $core = self::normalize(VipsImage::newFromBuffer($data))->copy();
        } catch (VipsException $e) {
            throw new CannotLoadImageException(previous: $e);
        }

        $core->set(self::MIME_FIELD, str_replace('/x-', '/', (new finfo(FILEINFO_MIME_TYPE))->buffer($data)));

        return $core;
    }

    public function newImage(int $width, int $height, Color $color): VipsImage
    {
        return VipsImage::black($width, $height)
            ->newFromImage($this->parseColor($color)->getInk())
            ->copy(['interpretation' => Interpretation::SRGB]);
    }

    public function parseColor(Color $color): VipsColor
    {
        return new VipsColor($color);
    }

    /**
     * Bring an image to the layout every alteration expects: 8-bit sRGB with an alpha band.
     */
    public static function normalize(VipsImage $core): VipsImage
    {
        if ($core->interpretation !== Interpretation::SRGB || $core->format !== BandFormat::UCHAR) {
            $core = $core->colourspace(Interpretation::SRGB)->cast(BandFormat::UCHAR);
        }

        return $core->hasAlpha() ? $core : $core->bandjoin_const([255]);
    }

    /**
     * @throws FormatNotSupportedException
     */
    public function save(Image $image, string $path, Format $format, int $quality): bool
    {
        [$core, $saver, $options] = $this->encoder($image->getCore(), $format, $quality);
        $core->{$saver}($path, $options);

        return true;
    }

    /**
     * @throws FormatNotSupportedException
     */
    public function getStream(Image $image, Format $format, int $quality): StreamInterface
    {
        [$core, $saver, $options] = $this->encoder($image->getCore(), $format, $quality);

        return Utils::streamFor($core->{$saver.'_buffer'}($options));
    }

    /**
     * @return array{VipsImage, string, array<string, mixed>}
     * @throws FormatNotSupportedException
     */
    private function encoder(VipsImage $core, Format $format, int $quality): array
    {
        $interlace = $core->typeOf('interlaced') !== 0 && $core->get('interlaced') !== 0;

        [$saver, $options] = match ($format) {
            Format::PNG => ['pngsave', ['interlace' => $interlace]],
            Format::JPG => ['jpegsave', ['Q' => $quality, 'interlace' => $interlace]],
            Format::WEBP => ['webpsave', ['Q' => $quality]],
            Format::GIF => ['gifsave', ['interlace' => $interlace]],
            Format::BMP => ['magicksave', ['format' => 'bmp']],
            Format::TIFF => ['tiffsave', ['Q' => $quality]],
            Format::HEIC => ['heifsave', ['Q' => $quality, 'compression' => ForeignHeifCompression::HEVC]],
            Format::AVIF => ['heifsave', ['Q' => $quality, 'compression' => ForeignHeifCompression::AV1]],
        };

        if (!self::hasOperation($saver)) {
            throw new FormatNotSupportedException(
                strtoupper($format->name()).' format is not supported by this libvips installation.'
            );
        }

        if ($core->typeOf(self::STRIP_METADATA_FIELD) !== 0) {
            $options['keep'] = ForeignKeep::NONE;
        }

        if ($format === Format::JPG) {
            $core = $core->flatten(['background' => [255, 255, 255]]);
        }

        return [$core, $saver, $options];
    }

    private static function hasOperation(string $name): bool
    {
        try {
            VipsOperation::newFromName($name);
        } catch (VipsException) {
            return false;
        }

        return true;
    }

    public function clone(Image $image): VipsImage
    {
        return $image->getCore()->copy();
    }

    public function clear(?Image $image = null, ?object $raw = null): void
    {
        // Nothing to do: libvips frees an image once PHP drops the last reference to it.
    }

    public function getData(): array
    {
        return [];
    }
}
