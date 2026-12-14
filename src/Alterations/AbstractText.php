<?php

namespace SergiX44\ImageZen\Alterations;

use Jcupitt\Vips\BlendMode;
use Jcupitt\Vips\Image as VipsImage;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Drivers\Driver;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Gd\GdText;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickText;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsEditCore;
use SergiX44\ImageZen\Drivers\Vips\VipsText;
use SergiX44\ImageZen\Image;

abstract class AbstractText extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    use VipsEditCore;

    public function writeWithGd(Image $image, GdText $text, Driver $driver, int $x, int $y): void
    {
        $color = $driver->parseColor($text->color);
        $box = $text->getBox();

        $opt = [];
        if ($text->interline !== null) {
            $opt['linespacing'] = $text->interline;
        }

        if ($text->hasFont()) {
            if (!$text->startsAtBaseline()) {
                switch ($text->align) {
                    case Position::TOP:
                    case Position::TOP_MIDDLE:
                        $x -= round(($box->upperLeft->x + $box->upperRight->x) / 2);
                        $y -= round(($box->upperLeft->y + $box->upperRight->y) / 2);

                        break;
                    case Position::RIGHT:
                    case Position::TOP_RIGHT:
                        $x -= $box->upperRight->x;
                        $y -= $box->upperRight->y;

                        break;
                    case Position::LEFT:
                    case Position::TOP_LEFT:
                        $x -= $box->upperLeft->x;
                        $y -= $box->upperLeft->y;

                        break;
                    case Position::CENTER_MIDDLE:
                    case Position::CENTER:
                        $x -= round(($box->lowerLeft->x + $box->upperRight->x) / 2);
                        $y -= round(($box->lowerLeft->y + $box->upperRight->y) / 2);

                        break;
                    case Position::CENTER_RIGHT:
                        $x -= round(($box->lowerRight->x + $box->upperRight->x) / 2);
                        $y -= round(($box->lowerRight->y + $box->upperRight->y) / 2);

                        break;

                    case Position::CENTER_LEFT:
                        $x -= round(($box->lowerLeft->x + $box->upperLeft->x) / 2);
                        $y -= round(($box->lowerLeft->y + $box->upperLeft->y) / 2);

                        break;
                    case Position::BOTTOM:
                    case Position::BOTTOM_MIDDLE:
                        $x -= round(($box->lowerLeft->x + $box->lowerRight->x) / 2);
                        $y -= round(($box->lowerLeft->y + $box->lowerRight->y) / 2);

                        break;
                    case Position::BOTTOM_RIGHT:
                        $x -= $box->lowerRight->x;
                        $y -= $box->lowerRight->y;

                        break;
                    case Position::BOTTOM_LEFT:
                        $x -= $box->lowerLeft->x;
                        $y -= $box->lowerLeft->y;

                        break;
                }
            }

            if ($text->background !== null) {
                $this->gdTextBackground($image, $text, $driver, $x, $y, $opt);
            }

            // the shadow goes under the stroke
            if ($text->hasShadow()) {
                $shadowColor = $driver->parseColor($text->shadowColor);
                imagettftext(
                    $image->getCore(),
                    $text->getPointSize(),
                    $text->angle,
                    $x + $text->shadowX,
                    $y + $text->shadowY,
                    $shadowColor->getInt(),
                    $text->fontPath,
                    $text->parsedText(),
                    $opt
                );
            }

            if ($text->stroke !== null) {
                $strokeColor = $driver->parseColor($text->strokeColor);
                $stroke = $text->stroke;
                for ($sx = ($x - abs($stroke)); $sx <= ($x + abs($stroke)); $sx++) {
                    for ($sy = ($y - abs($stroke)); $sy <= ($y + abs($stroke)); $sy++) {
                        imagettftext(
                            $image->getCore(),
                            $text->getPointSize(),
                            $text->angle,
                            $sx,
                            $sy,
                            $strokeColor->getInt(),
                            $text->fontPath,
                            $text->parsedText(),
                            $opt
                        );
                    }
                }
            }

            // enable alphablending for imagettftext
            imagealphablending($image->getCore(), true);

            // draw ttf text
            imagettftext(
                $image->getCore(),
                $text->getPointSize(),
                $text->angle,
                $x,
                $y,
                $color->getInt(),
                $text->fontPath,
                $text->parsedText(),
                $opt
            );

            return;
        }

        // get box size
        $size = $box->getSize();
        $width = $size->width;
        $height = $size->height;

        // internal font specific position corrections
        if ($text->getInternalFont() === 1) {
            $topFix = 1;
            $bottomFix = 2;
        } elseif ($text->getInternalFont() === 3) {
            $topFix = 2;
            $bottomFix = 4;
        } else {
            $topFix = 3;
            $bottomFix = 4;
        }

        // x-position corrections for horizontal alignment
        switch ($text->align) {
            case Position::CENTER:
            case Position::CENTER_MIDDLE:
            case Position::TOP:
            case Position::TOP_MIDDLE:
            case Position::BOTTOM:
            case Position::BOTTOM_MIDDLE:
                $x = ceil($x - ($width / 2));

                break;

            case Position::RIGHT:
            case Position::CENTER_RIGHT:
            case Position::TOP_RIGHT:
            case Position::BOTTOM_RIGHT:
                $x = ceil($x - $width) + 1;

                break;
        }

        // y-position corrections for vertical alignment
        switch ($text->align) {
            case Position::CENTER:
            case Position::CENTER_MIDDLE:
            case Position::CENTER_LEFT:
            case Position::CENTER_RIGHT:
                $y = ceil($y - ($height / 2));

                break;

            case Position::TOP:
            case Position::TOP_MIDDLE:
            case Position::TOP_LEFT:
            case Position::TOP_RIGHT:
            case Position::LEFT:
            case Position::RIGHT:
                $y = ceil($y - $topFix);

                break;

            default:
            case Position::BOTTOM:
            case Position::BOTTOM_MIDDLE:
            case Position::BOTTOM_LEFT:
            case Position::BOTTOM_RIGHT:
                $y = round($y - $height + $bottomFix);

                break;
        }

        // imagestring() draws a single line: draw the lines one under the other, lined up as the alignment says
        [$fractionX] = $text->align->textAnchor();
        $lineHeight = $text->getInternalFontHeight();
        $lines = [];
        foreach (explode("\n", $text->text) as $i => $line) {
            $lineWidth = $text->getBoxFor($line)->getSize()->width;
            $lines[] = [$line, (int) round($x + ($width - $lineWidth) * $fractionX), (int) $y + $i * $lineHeight, $lineWidth];
        }
        $font = $text->getInternalFont();

        if ($text->background !== null) {
            imagealphablending($image->getCore(), true);
            $backgroundColor = $driver->parseColor($text->background)->getInt();
            foreach ($lines as [$line, $lineX, $lineY, $lineWidth]) {
                if ($line !== '') {
                    imagefilledrectangle($image->getCore(), $lineX, $lineY, $lineX + $lineWidth - 1, $lineY + $lineHeight - 1, $backgroundColor);
                }
            }
        }

        // the shadow goes under the stroke
        if ($text->hasShadow()) {
            $shadowColor = $driver->parseColor($text->shadowColor)->getInt();
            foreach ($lines as [$line, $lineX, $lineY]) {
                imagestring($image->getCore(), $font, $lineX + $text->shadowX, $lineY + $text->shadowY, $line, $shadowColor);
            }
        }

        if ($text->stroke !== null) {
            $strokeColor = $driver->parseColor($text->strokeColor)->getInt();
            $stroke = (int) abs($text->stroke);
            foreach ($lines as [$line, $lineX, $lineY]) {
                for ($sx = $lineX - $stroke; $sx <= $lineX + $stroke; $sx++) {
                    for ($sy = $lineY - $stroke; $sy <= $lineY + $stroke; $sy++) {
                        imagestring($image->getCore(), $font, $sx, $sy, $line, $strokeColor);
                    }
                }
            }
        }

        foreach ($lines as [$line, $lineX, $lineY]) {
            imagestring($image->getCore(), $font, $lineX, $lineY, $line, $color->getInt());
        }
    }

    /**
     * A rectangle behind every line of a TrueType text, from the ascender to the descender of the font, turned with
     * the text around the start of its first baseline, at x, y.
     *
     * @param array<string, mixed> $opt The options of imagettftext()
     */
    private function gdTextBackground(Image $image, GdText $text, Driver $driver, int|float $x, int|float $y, array $opt): void
    {
        $size = $text->getPointSize();
        // letters going as high and as low as the font does, on the first line and on the second one
        $reference = 'Hdgjpqy|';
        $first = imagettfbbox($size, 0, $text->fontPath, $reference, $opt);
        $second = imagettfbbox($size, 0, $text->fontPath, "\n$reference", $opt);
        // with a line above, the box reaches up to the start of the text: only its bottom moves with the line
        $advance = $second[1] - $first[1];

        $radians = deg2rad($text->angle);
        [$cos, $sin] = [cos($radians), sin($radians)];
        $color = $driver->parseColor($text->background)->getInt();
        imagealphablending($image->getCore(), true);

        foreach (explode("\n", $text->text) as $i => $line) {
            if (trim($line) === '') {
                continue;
            }

            $lineText = clone $text;
            $lineText->text = $line;
            $box = imagettfbbox($size, 0, $text->fontPath, $lineText->parsedText(), $opt);
            [$left, $right] = [min($box[0], $box[6]), max($box[2], $box[4])];
            [$top, $bottom] = [$first[5] + $i * $advance, $first[1] + $i * $advance];

            $points = [];
            foreach ([[$left, $top], [$right, $top], [$right, $bottom], [$left, $bottom]] as [$cornerX, $cornerY]) {
                // GD turns the text counter-clockwise, with the y axis pointing down
                $points[] = (int) round($x + $cornerX * $cos + $cornerY * $sin);
                $points[] = (int) round($y - $cornerX * $sin + $cornerY * $cos);
            }

            imagefilledpolygon($image->getCore(), $points, $color);
        }
    }

    public function writeWithImagick(Image $image, ImagickText $text, Driver $driver, int $x, int $y): void
    {
        $color = $driver->parseColor($text->color);

        $draw = $text->draw();
        $draw->setFillColor($color->getPixel());

        // ImageMagick lines up every line on x, and draws the first baseline at y
        [$fractionX, $fractionY] = $text->align->textAnchor();
        $draw->setTextAlignment(match ($fractionX) {
            0.5 => \Imagick::ALIGN_CENTER,
            1.0 => \Imagick::ALIGN_RIGHT,
            default => \Imagick::ALIGN_LEFT,
        });

        // from the anchor down to the first baseline, turned with the text as it turns around where it starts
        $drop = $text->startsAtBaseline() ? 0 : $text->baseline() - $fractionY * $text->getBox()->getSize()->height;
        $radians = deg2rad($text->angle);
        $startX = $x + $drop * sin($radians);
        $startY = $y + $drop * cos($radians);

        $annotate = fn (\ImagickDraw $draw, int $offsetX = 0, int $offsetY = 0) => $image->getCore()->annotateImage(
            $draw,
            $startX + $offsetX,
            $startY + $offsetY,
            $text->angle * (-1),
            $text->text
        );

        // every pass gets its own draw, so the background is painted once, under the shadow
        if ($text->background !== null) {
            $background = clone $draw;
            $background->setTextUnderColor($driver->parseColor($text->background)->getPixel());
            $background->setFillColor('transparent');
            $annotate($background);
        }

        if ($text->hasShadow()) {
            $shadow = clone $draw;
            $shadow->setFillColor($driver->parseColor($text->shadowColor)->getPixel());
            $annotate($shadow, $text->shadowX, $text->shadowY);
        }

        if ($text->stroke !== null) {
            // ImageMagick strokes along the outline, half inside the letters: draw a stroke twice as wide under the
            // fill, so the outline grows the letters by the stroke width as with GD and libvips
            $strokeColor = $driver->parseColor($text->strokeColor)->getPixel();
            $outline = clone $draw;
            $outline->setStrokeColor($strokeColor);
            $outline->setStrokeWidth(2 * $text->stroke);
            $outline->setStrokeAntialias(true);
            $outline->setStrokeLineJoin(\Imagick::LINEJOIN_ROUND);
            $outline->setFillColor($strokeColor);
            $annotate($outline);
        }

        $annotate($draw);
    }

    public function writeWithVips(Image $image, VipsText $text, int $x, int $y): void
    {
        $layout = $text->layout();

        // room around the block for the stroke and the shadow
        $stroke = (int) ceil($text->stroke ?? 0);
        $pad = $stroke + max(abs($text->shadowX), abs($text->shadowY));
        $width = $layout->width + 2 * $pad;
        $height = $layout->height + 2 * $pad;
        $mask = $layout->mask->embed($pad, $pad, $width, $height);

        $layers = [];

        if ($text->background !== null) {
            $area = VipsImage::black($width, $height);
            foreach ($layout->lines as [$left, $top, $lineWidth, $lineHeight]) {
                $area = $area->draw_rect([255], $left + $pad, $top + $pad, $lineWidth, $lineHeight, ['fill' => true]);
            }
            $layers[] = $this->vipsPaint($area, $text->background);
        }

        if ($text->hasShadow()) {
            $shadow = $layout->mask->embed($pad + $text->shadowX, $pad + $text->shadowY, $width, $height);
            $layers[] = $this->vipsPaint($shadow, $text->shadowColor);
        }

        if ($stroke > 0) {
            // taking the strongest coverage around each pixel grows the glyphs by the stroke width
            $window = 2 * $stroke + 1;
            $layers[] = $this->vipsPaint($mask->rank($window, $window, $window * $window - 1), $text->strokeColor);
        }

        $layers[] = $this->vipsPaint($mask, $text->color);

        $block = array_shift($layers);
        if ($layers !== []) {
            $block = $block->composite($layers, array_fill(0, count($layers), BlendMode::OVER));
        }

        if ($text->startsAtBaseline()) {
            [$anchorX, $anchorY] = [0, $layout->baseline];
        } else {
            [$fractionX, $fractionY] = $text->align->textAnchor();
            [$anchorX, $anchorY] = [$layout->width * $fractionX, $layout->height * $fractionY];
        }
        $anchorX += $pad;
        $anchorY += $pad;

        if ($text->angle !== 0) {
            // libvips turns clockwise, text angles go counter-clockwise
            $angle = -$text->angle;
            $block = $this->vipsPremultiplied($block, fn (VipsImage $premultiplied) => $premultiplied->rotate($angle));

            // the rotated block keeps in its offsets where its origin went
            $radians = deg2rad($angle);
            [$anchorX, $anchorY] = [
                $anchorX * cos($radians) - $anchorY * sin($radians) + $block->xoffset,
                $anchorX * sin($radians) + $anchorY * cos($radians) + $block->yoffset,
            ];
        }

        $this->replaceCore($image, $this->vipsCore($image)->composite2($block, BlendMode::OVER, [
            'x' => (int) round($x - $anchorX),
            'y' => (int) round($y - $anchorY),
        ]));
    }
}
