<?php

namespace SergiX44\ImageZen\Alterations;

use InvalidArgumentException;
use Jcupitt\Vips\BlendMode;
use Jcupitt\Vips\Image as VipsImage;
use RuntimeException;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Drivers\Gd\Gd;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\Imagick;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\Vips;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class Fill extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'fill';

    protected ?Color $color = null;
    protected ?Image $tile = null;
    protected ?int $x = null;
    protected ?int $y = null;

    public function __construct(Image|Color $input, ?int $x = null, ?int $y = null)
    {
        $this->x = $x;
        $this->y = $y;
        if ($input instanceof Image) {
            $this->tile = $input;
        } else {
            $this->color = $input;
        }
    }

    public function applyWithGd(Image $image): null
    {
        $driver = $image->getDriver();
        if (!($driver instanceof Gd)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }

        $this->assertTileDriver($image);

        if ($this->tile !== null) {
            imagesettile($image->getCore(), $this->tile->getCore());
            $filling = IMG_COLOR_TILED;
        } else {
            $filling = $driver->parseColor($this->color)->getInt();
        }

        $width = $image->width();
        $height = $image->height();
        $resource = $image->getCore();

        imagealphablending($resource, true);

        if ($this->x !== null && $this->y !== null) {
            // resource should be visible through transparency
            $base = $image->getDriver()->newImage($width, $height, Color::transparent());
            imagecopy($base, $resource, 0, 0, 0, 0, $width, $height);

            // floodfill if exact position is defined
            imagefill($resource, $this->x, $this->y, $filling);

            // copy filled original over base
            imagecopy($base, $resource, 0, 0, 0, 0, $width, $height);

            // set base as new resource-core
            $this->replaceCore($image, $base);
        } else {
            // fill whole image otherwise
            imagefilledrectangle($resource, 0, 0, $width - 1, $height - 1, $filling);
        }

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $driver = $image->getDriver();
        if (!($driver instanceof Imagick)) {
            throw new RuntimeException('Invalid driver for this alteration');
        }

        // flood fill if coordinates are set
        if ($this->x !== null && $this->y !== null) {
            // flood fill with texture
            if ($this->tile !== null) {
                // create tile
                $tile = clone $image->getCore();

                // mask away color at position
                $tile->transparentPaintImage($tile->getImagePixelColor($this->x, $this->y), 0, 0, false);

                // create canvas
                $canvas = clone $image->getCore();

                // fill canvas with texture
                $canvas = $canvas->textureImage($this->tile->getCore());

                // merge canvas and tile
                $canvas->compositeImage($tile, \Imagick::COMPOSITE_DEFAULT, 0, 0);

                // replace image core
                $this->replaceCore($image, $canvas);
                // flood fill with color
            } elseif ($this->color !== null) {
                $core = $image->getCore();
                $core->floodfillPaintImage(
                    $driver->parseColor($this->color)->getPixel(),
                    0,
                    $core->getImagePixelColor($this->x, $this->y),
                    $this->x,
                    $this->y,
                    false,
                    \Imagick::CHANNEL_ALL
                );
            }
        } else {
            if ($this->tile !== null) {
                // fill whole image with texture
                $this->replaceCore($image, $image->getCore()->textureImage($this->tile->getCore()));
            } elseif ($this->color !== null) {
                // fill whole image with color
                $draw = new \ImagickDraw();
                $draw->setFillColor($driver->parseColor($this->color)->getPixel());
                $draw->rectangle(0, 0, $image->width(), $image->height());
                $image->getCore()->drawImage($draw);
            }
        }

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        $this->assertTileDriver($image);
        $core = $this->vipsCore($image);

        if ($this->tile !== null) {
            $tile = Vips::normalize($this->tile->getCore());
            $filling = $tile
                ->replicate((int) ceil($core->width / $tile->width), (int) ceil($core->height / $tile->height))
                ->crop(0, 0, $core->width, $core->height);
        } else {
            $filling = $image->getDriver()->newImage($core->width, $core->height, $this->color);
        }

        if ($this->x !== null && $this->y !== null) {
            // flood fill: only the area of the same colour connected to the position
            $area = VipsImage::black($core->width, $core->height)
                ->draw_flood([255], $this->x, $this->y, ['test' => $core, 'equal' => true]);
            $filling = $this->vipsMultiplyAlpha($filling, $area);
        }

        $this->replaceCore($image, $core->composite2($filling, BlendMode::OVER));

        return null;
    }

    private function assertTileDriver(Image $image): void
    {
        if ($this->tile !== null && $this->tile->getDriver()::class !== $image->getDriver()::class) {
            throw new InvalidArgumentException('The tile image must use the same driver as the main image.');
        }
    }
}
