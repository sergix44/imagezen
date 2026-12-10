<?php

namespace SergiX44\ImageZen\Drivers\Vips;

use Jcupitt\Vips\BandFormat;
use Jcupitt\Vips\Image as VipsImage;
use SergiX44\ImageZen\Draws\Box;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Draws\Text;
use SergiX44\ImageZen\Shapes\Point;

class VipsText extends Text
{
    public function getBox(): Box
    {
        $layout = $this->layout();

        return (new Size($layout->width, $layout->height, new Point()))->getBox();
    }

    public function layout(): VipsTextLayout
    {
        // the ink of an "I" stands on the baseline, and a second one sits a line pitch lower
        $probe = $this->render('I');
        $baseline = $probe->yoffset + $probe->height;
        $probe = $this->render("I\nI");
        $lineHeight = $probe->yoffset + $probe->height - $baseline;
        $pitch = (int) round($lineHeight * ($this->interline ?? 1));

        $inks = [];
        $widths = [];
        foreach (explode("\n", $this->text) as $line) {
            $ink = trim($line) === '' ? null : $this->render($line);
            $inks[] = $ink;
            // the ink lacks the side bearings, take the left one for both sides
            $widths[] = $ink === null ? 0 : $ink->width + 2 * $ink->xoffset;
        }

        $width = max(1, ...$widths);
        $height = (count($inks) - 1) * $pitch + $lineHeight;
        $align = match ($this->align) {
            Position::TOP, Position::TOP_MIDDLE, Position::CENTER, Position::CENTER_MIDDLE, Position::BOTTOM, Position::BOTTOM_MIDDLE => 0.5,
            Position::RIGHT, Position::TOP_RIGHT, Position::CENTER_RIGHT, Position::BOTTOM_RIGHT => 1,
            default => 0,
        };

        $mask = VipsImage::black($width, $height);
        $lines = [];
        foreach ($inks as $i => $ink) {
            $left = (int) round(($width - $widths[$i]) * $align);
            $top = $i * $pitch;
            $lines[] = [$left, $top, $widths[$i], $lineHeight];

            if ($ink !== null) {
                // lines can overlap when the interline is tight, so their coverage adds up
                $mask = $mask->add($ink->embed($left + $ink->xoffset, $top + $ink->yoffset, $width, $height));
            }
        }

        return new VipsTextLayout($width, $height, $baseline, $mask->cast(BandFormat::UCHAR), $lines);
    }

    /**
     * Render a line of text as a mask cropped to its ink, with xoffset and yoffset set to the
     * position of the ink from the top left corner of the line.
     */
    private function render(string $text): VipsImage
    {
        $options = [
            'font' => FontDescription::for($this->hasFont() ? $this->fontPath : null, $this->size),
            'dpi' => 72,
        ];

        if ($this->hasFont()) {
            $options['fontfile'] = $this->fontPath;
        }

        // the text is Pango markup
        return VipsImage::text(htmlspecialchars($text, ENT_NOQUOTES | ENT_XML1), $options);
    }
}
