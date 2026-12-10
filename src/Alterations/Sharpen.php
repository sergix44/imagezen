<?php

namespace SergiX44\ImageZen\Alterations;

use Jcupitt\Vips\Image as VipsImage;
use Jcupitt\Vips\Precision;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Image;

class Sharpen extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public static string $id = 'sharpen';

    public function __construct(
        public int $amount,
    ) {
    }

    public function applyWithGd(Image $image): null
    {
        imageconvolution($image->getCore(), $this->matrix(), 1, 0);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $image->getCore()->unsharpMaskImage(1, 1, $this->amount / 6.25, 0);

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        $matrix = VipsImage::newFromArray($this->matrix());

        $this->replaceCore($image, $this->vipsColorBands(
            $this->vipsCore($image),
            fn (VipsImage $colors) => $colors->conv($matrix, ['precision' => Precision::FLOAT])
        ));

        return null;
    }

    /**
     * @return array<array<float>>
     */
    private function matrix(): array
    {
        $min = $this->amount >= 10 ? $this->amount * -0.01 : 0;
        $max = $this->amount * -0.025;
        $abs = ((4 * $min + 4 * $max) * -1) + 1;

        return [
            [$min, $max, $min],
            [$max, $abs, $max],
            [$min, $max, $min],
        ];
    }
}
