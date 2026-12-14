<?php

use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Draws\Text;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Point;

/*
 * Text drawing, through every combination of the Text options: alignments, angles, stroke, shadow, background,
 * interline and, for fitText(), wrap, baseline position and fit.
 *
 * The checks read the pixels instead of comparing snapshots, which differ with the version of the libraries that
 * draw the text: where the ink is, and which colours it has. Every layer of the text has its own colour: the letters
 * red, the stroke blue, the shadow green and the background yellow.
 */

const TEXT_SIZE = 40;
const TEXT_STROKE = 2;
const TEXT_SHADOW = 4;

// Helpers

function textPixels(Image $image): GdImage
{
    $pixels = imagecreatefromstring((string) $image->stream());
    // ImageMagick saves few colours as a palette, where imagecolorat() gives the index instead of the colour
    imagepalettetotruecolor($pixels);
    imagesavealpha($pixels, true);

    return $pixels;
}

/**
 * The box of the pixels that are not almost transparent: left, top, right and bottom, the last two exclusive.
 *
 * @return array{int, int, int, int}|null
 */
function textInk(Image $image): ?array
{
    $pixels = textPixels($image);
    [$width, $height] = [imagesx($pixels), imagesy($pixels)];
    $left = $top = PHP_INT_MAX;
    $right = $bottom = PHP_INT_MIN;

    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            // GD alpha goes from 0, opaque, to 127, transparent
            if (((imagecolorat($pixels, $x, $y) >> 24) & 0x7F) < 100) {
                $left = min($left, $x);
                $top = min($top, $y);
                $right = max($right, $x + 1);
                $bottom = max($bottom, $y + 1);
            }
        }
    }

    return $left === PHP_INT_MAX ? null : [$left, $top, $right, $bottom];
}

/**
 * How many opaque pixels are within the tolerance of each colour, on every channel, in one pass over the image.
 *
 * @param array<string, Color> $colors
 * @return array<string, int>
 */
function textCountColors(Image $image, array $colors, int $tolerance = 40): array
{
    $pixels = textPixels($image);
    $counts = array_map(fn () => 0, $colors);

    for ($y = 0; $y < imagesy($pixels); $y++) {
        for ($x = 0; $x < imagesx($pixels); $x++) {
            $value = imagecolorat($pixels, $x, $y);
            if ((($value >> 24) & 0x7F) >= 10) {
                continue;
            }
            [$red, $green, $blue] = [($value >> 16) & 0xFF, ($value >> 8) & 0xFF, $value & 0xFF];
            foreach ($colors as $name => $color) {
                if (abs($red - $color->red) <= $tolerance && abs($green - $color->green) <= $tolerance && abs($blue - $color->blue) <= $tolerance) {
                    $counts[$name]++;
                }
            }
        }
    }

    return $counts;
}

function textCountColor(Image $image, Color $color, int $tolerance = 40): int
{
    return textCountColors($image, ['color' => $color], $tolerance)['color'];
}

/**
 * Expect the letters, and only the decorations that are enabled, in their colours.
 */
function textExpectLayers(Image $image, bool $stroke, bool $shadow, bool $background): void
{
    $counts = textCountColors($image, [
        'letters' => Color::rgb(255, 0, 0),
        'stroke' => Color::rgb(0, 0, 255),
        'shadow' => Color::rgb(0, 255, 0),
        'background' => Color::rgb(255, 255, 0),
    ]);

    expect($counts['letters'])->toBeGreaterThan(200, 'letters');
    foreach (['stroke' => $stroke, 'shadow' => $shadow, 'background' => $background] as $name => $enabled) {
        $enabled ? expect($counts[$name])->toBeGreaterThan(30, $name) : expect($counts[$name])->toBe(0, $name);
    }
}

/**
 * The ink box grown by the given margin on every side.
 */
function textGrow(array $box, int $margin): array
{
    return [$box[0] - $margin, $box[1] - $margin, $box[2] + $margin, $box[3] + $margin];
}

function textExpectInside(array $inner, array $outer, string $what): void
{
    expect($inner[0])->toBeGreaterThanOrEqual($outer[0], "$what: left")
        ->and($inner[1])->toBeGreaterThanOrEqual($outer[1], "$what: top")
        ->and($inner[2])->toBeLessThanOrEqual($outer[2], "$what: right")
        ->and($inner[3])->toBeLessThanOrEqual($outer[3], "$what: bottom");
}

/**
 * Apply the decorations named by the flags, each in its own colour.
 */
function textDecorate(Text $text, bool $stroke, bool $shadow, bool $background): Text
{
    $text->color(Color::rgb(255, 0, 0));
    if ($stroke) {
        $text->stroke(TEXT_STROKE, Color::rgb(0, 0, 255));
    }
    if ($shadow) {
        $text->shadow(TEXT_SHADOW, TEXT_SHADOW, Color::rgb(0, 255, 0));
    }
    if ($background) {
        $text->background(Color::rgb(255, 255, 0));
    }

    return $text;
}

// Datasets

dataset('alignments', [
    'top left' => [Position::TOP_LEFT],
    'top' => [Position::TOP],
    'top right' => [Position::TOP_RIGHT],
    'center left' => [Position::CENTER_LEFT],
    'center' => [Position::CENTER],
    'center right' => [Position::CENTER_RIGHT],
    'bottom left' => [Position::BOTTOM_LEFT],
    'bottom' => [Position::BOTTOM],
    'bottom right' => [Position::BOTTOM_RIGHT],
]);

// stroke, shadow, background
dataset('decorations', [
    'stroke' => [true, false, false],
    'shadow' => [false, true, false],
    'background' => [false, false, true],
    'stroke and shadow' => [true, true, false],
    'stroke and background' => [true, false, true],
    'shadow and background' => [false, true, true],
    'stroke, shadow and background' => [true, true, true],
]);

dataset('angles', [
    'no angle' => [0],
    '30 degrees' => [30],
    '90 degrees' => [90],
    '180 degrees' => [180],
    '-45 degrees' => [-45],
]);

dataset('aliases', [
    'top' => [Position::TOP, Position::TOP_MIDDLE],
    'center' => [Position::CENTER, Position::CENTER_MIDDLE],
    'bottom' => [Position::BOTTOM, Position::BOTTOM_MIDDLE],
    'right' => [Position::RIGHT, Position::TOP_RIGHT],
]);

// text()

it('keeps a text in place whatever its decorations', function ($backend, Position $align, int $angle, bool $stroke, bool $shadow, bool $background) {
    prepare($this, '_', $backend);

    $write = fn (Closure $style) => Image::canvas(320, 320, backend: $backend)
        ->text("Hag\nqW", 160, 160, fn (Text $text) => $style($text->size(TEXT_SIZE)->align($align)->angle($angle)));

    $plain = textInk($write(fn (Text $text) => $text->color(Color::rgb(255, 0, 0))));
    $decorated = textInk($write(fn (Text $text) => textDecorate($text, $stroke, $shadow, $background)));

    // the letters do not move: the decorations only add ink around them
    textExpectInside($plain, textGrow($decorated, 1), 'the plain text in the decorated one');

    // the background may cover the whole line height, around the letters
    $margin = ($stroke ? TEXT_STROKE : 0) + ($shadow ? TEXT_SHADOW : 0) + ($background ? (int) (TEXT_SIZE * 0.5) : 0) + 3;
    textExpectInside($decorated, textGrow($plain, $margin), 'the decorated text around the plain one');
})->with('backends', 'alignments', [0, 30], 'decorations');

it('draws every decoration of a text in its colour', function ($backend, int $angle, bool $stroke, bool $shadow, bool $background) {
    prepare($this, '_', $backend);

    $image = Image::canvas(240, 240, Color::white(), $backend)
        ->text('Hello', 120, 120, fn (Text $text) => textDecorate($text->size(TEXT_SIZE)->align(Position::CENTER)->angle($angle), $stroke, $shadow, $background));

    textExpectLayers($image, $stroke, $shadow, $background);
})->with('backends', 'angles', 'decorations');

it('draws the shadow of a text under its stroke, and the background under the shadow', function ($backend, int $angle) {
    prepare($this, '_', $backend);

    $write = fn (int $shadow, bool $background) => Image::canvas(500, 500, Color::white(), $backend)
        ->text('Hello', 250, 250, function (Text $text) use ($angle, $shadow, $background) {
            $text->size(TEXT_SIZE)->align(Position::CENTER)->angle($angle)
                ->color(Color::rgb(255, 0, 0))
                ->stroke(3, Color::rgb(0, 0, 255))
                ->shadow($shadow, $shadow, Color::rgb(0, 255, 0));
            if ($background) {
                $text->background(Color::rgb(255, 255, 0));
            }
        });

    // a shadow 1 pixel away is all under a stroke 3 pixels wide
    expect(textCountColor($write(1, false), Color::rgb(0, 255, 0), 30))->toBeLessThanOrEqual(5)
        // a shadow farther away peeks out of the stroke, on top of the background
        ->and(textCountColor($write(TEXT_SHADOW + 3, true), Color::rgb(0, 255, 0), 30))->toBeGreaterThan(30);
})->with('backends', [0, 30]);

it('places the center of a text on x, y at any angle', function ($backend, int $angle) {
    prepare($this, '_', $backend);

    [$left, $top, $right, $bottom] = textInk(Image::canvas(500, 500, backend: $backend)
        ->text("Hello World\nsecond line", 250, 250, fn (Text $text) => $text->size(TEXT_SIZE)->align(Position::CENTER)->angle($angle)));

    // the ink is the block without the space above the capitals and below the last baseline
    expect(($left + $right) / 2)->toBeBetween(250 - TEXT_SIZE * 0.25, 250 + TEXT_SIZE * 0.25)
        ->and(($top + $bottom) / 2)->toBeBetween(250 - TEXT_SIZE * 0.25, 250 + TEXT_SIZE * 0.25);
})->with('backends', 'angles');

it('turns a text with its angle', function ($backend, Position $align) {
    prepare($this, '_', $backend);

    $ink = fn (int $angle) => textInk(Image::canvas(600, 600, backend: $backend)
        ->text('Hello World', 300, 300, fn (Text $text) => $text->size(TEXT_SIZE)->align($align)->angle($angle)));
    $size = fn (array $box) => [$box[2] - $box[0], $box[3] - $box[1]];

    [$width, $height] = $size($ink(0));
    expect($width)->toBeGreaterThan(2 * $height);

    // a quarter turn swaps width and height
    foreach ([90, 270, -90] as $angle) {
        [$turnedWidth, $turnedHeight] = $size($ink($angle));
        expect($turnedWidth)->toBeBetween($height - 4, $height + 4, "width at $angle degrees")
            ->and($turnedHeight)->toBeBetween($width - 4, $width + 4, "height at $angle degrees");
    }

    // half a turn keeps them
    [$turnedWidth, $turnedHeight] = $size($ink(180));
    expect($turnedWidth)->toBeBetween($width - 4, $width + 4)
        ->and($turnedHeight)->toBeBetween($height - 4, $height + 4);
})->with('backends', 'alignments');

it('places the point of a text named by its alignment on x, y', function ($backend, Position $align) {
    prepare($this, '_', $backend);

    [$left, $top, $right, $bottom] = textInk(Image::canvas(500, 500, backend: $backend)
        ->text("Hag\nHag", 250, 250, fn (Text $text) => $text->size(TEXT_SIZE)->align($align)));
    [$fractionX, $fractionY] = $align->textAnchor();

    if ($align === Position::TOP_LEFT) {
        // the default: the first baseline starts on x, y, the capitals above it
        expect($left)->toBeBetween(250, 256)
            ->and($top)->toBeBetween(250 - TEXT_SIZE, 250 - TEXT_SIZE * 0.6);

        return;
    }

    // the ink lacks the side bearings, and the space above the capitals and below the descenders
    expect($left + ($right - $left) * $fractionX)->toBeBetween(250 - 6, 250 + 6)
        ->and($top + ($bottom - $top) * $fractionY)->toBeBetween(250 - TEXT_SIZE * 0.3, 250 + TEXT_SIZE * 0.3);
})->with('backends', 'alignments');

it('draws the alias of an alignment as the alignment itself', function ($backend, Position $alias, Position $align) {
    prepare($this, '_', $backend);

    $text = fn (Position $position) => textInk(Image::canvas(400, 300, backend: $backend)
        ->text("Hello\nWorld", 200, 150, fn (Text $text) => $text->size(TEXT_SIZE)->align($position)));
    $fit = fn (Position $position) => textInk(Image::canvas(400, 300, backend: $backend)
        ->fitText("Hello\nWorld", new Size(300, 200, new Point(50, 50)), fn (Text $text) => $text->size(TEXT_SIZE)->align($position)));

    expect($text($alias))->toBe($text($align))
        ->and($fit($alias))->toBe($fit($align));
})->with('backends', 'aliases');

it('grows a text with its size', function ($backend, int $angle) {
    prepare($this, '_', $backend);

    $heights = array_map(function (int $size) use ($backend, $angle) {
        [, $top, , $bottom] = textInk(Image::canvas(600, 600, backend: $backend)
            ->text('Hag', 300, 300, fn (Text $text) => $text->size($size)->align(Position::CENTER)->angle($angle)));

        return $bottom - $top;
    }, [10, 20, 40, 80]);

    expect($heights[1])->toBeGreaterThan($heights[0])
        ->and($heights[2])->toBeGreaterThan($heights[1])
        ->and($heights[3])->toBeGreaterThan($heights[2])
        // twice the size, twice the height
        ->and($heights[3] / $heights[2])->toBeBetween(1.8, 2.2);
})->with('backends', [0, 30]);

it('spaces the lines of a text with its interline', function ($backend, Position $align) {
    prepare($this, '_', $backend);

    $height = function (float $interline) use ($backend, $align) {
        [, $top, , $bottom] = textInk(Image::canvas(400, 600, backend: $backend)
            ->text("H\nH\nH", 200, 300, fn (Text $text) => $text->size(TEXT_SIZE)->align($align)->interline($interline)));

        return $bottom - $top;
    };

    [$single, $wide] = [$height(1), $height(2)];

    // two more gaps, each a font size wider
    expect($wide - $single)->toBeBetween(1.5 * TEXT_SIZE, 2.5 * TEXT_SIZE);
})->with('backends', [Position::TOP_LEFT, Position::CENTER, Position::BOTTOM_RIGHT]);

it('draws a text with every internal GD font and alignment', function (int $font, Position $align) {
    prepare($this, '_', SergiX44\ImageZen\Backend::GD);

    $image = Image::canvas(300, 300, backend: SergiX44\ImageZen\Backend::GD)
        ->text('Hello', 150, 150, fn (Text $text) => $text->font((string) $font)->align($align)->stroke(1, Color::blue())->shadow(1, 1));

    [$left, $top, $right, $bottom] = textInk($image);
    [$fractionX, $fractionY] = $align->textAnchor();

    expect($left + ($right - $left) * $fractionX)->toBeBetween(150 - 6, 150 + 6)
        ->and($top + ($bottom - $top) * $fractionY)->toBeBetween(150 - 8, 150 + 8);
})->with([1, 2, 3, 4, 5], 'alignments');

it('writes nothing for an empty text', function ($backend, string $empty) {
    prepare($this, '_', $backend);

    $style = fn (Text $text) => $text->size(TEXT_SIZE)->stroke(2)->align(Position::CENTER);

    expect(textInk(Image::canvas(200, 200, backend: $backend)->text($empty, 100, 100, $style)))->toBeNull()
        ->and(textInk(Image::canvas(200, 200, backend: $backend)->fitText($empty, new Size(150, 150, new Point(25, 25)), $style)))->toBeNull();
})->with('backends', ['empty' => [''], 'spaces' => ['   ']]);

// fitText()

it('aligns a text that fits a box, and every line in it', function ($backend, Position $align, bool $wrap) {
    prepare($this, '_', $backend);

    $box = [50, 50, 350, 250];
    $image = Image::canvas(400, 300, backend: $backend)
        ->fitText("Hello World\nfoo", new Size(300, 200, new Point(50, 50)), fn (Text $text) => $text->size(12)->align($align)->wrap($wrap)->fit(max: TEXT_SIZE));

    $ink = textInk($image);
    [$left, $top, $right, $bottom] = $ink;
    [$fractionX, $fractionY] = $align->textAnchor();

    // the ink may pass the measured width by a pixel or two of antialiasing
    textExpectInside($ink, textGrow($box, 3), 'the text in the box');
    // the side bearings, and the leading of the lines above the capitals and below the descenders
    expect($left + ($right - $left) * $fractionX)->toBeBetween(50 + 300 * $fractionX - 6, 50 + 300 * $fractionX + 6)
        ->and($top + ($bottom - $top) * $fractionY)->toBeBetween(50 + 200 * $fractionY - TEXT_SIZE * 0.4, 50 + 200 * $fractionY + TEXT_SIZE * 0.4);
})->with('backends', 'alignments', ['wrap' => [true], 'no wrap' => [false]]);

it('keeps a text that fits a box in place whatever its decorations', function ($backend, Position $align, int $angle, bool $stroke, bool $shadow, bool $background) {
    prepare($this, '_', $backend);

    $write = fn (Closure $style) => Image::canvas(500, 400, backend: $backend)
        ->fitText("Hag qW and more words\nthat wrap", new Size(300, 200, new Point(100, 100)), fn (Text $text) => $style(
            $text->size(TEXT_SIZE)->fit(min: TEXT_SIZE, max: TEXT_SIZE)->wrap()->align($align)->angle($angle)
        ));

    $plain = textInk($write(fn (Text $text) => $text->color(Color::rgb(255, 0, 0))));
    $decorated = textInk($write(fn (Text $text) => textDecorate($text, $stroke, $shadow, $background)));

    textExpectInside($plain, textGrow($decorated, 1), 'the plain text in the decorated one');

    // the background covers the whole line, a quarter of the font size above the capitals
    $margin = ($stroke ? TEXT_STROKE : 0) + ($shadow ? TEXT_SHADOW : 0) + ($background ? (int) (TEXT_SIZE * 0.5) : 0) + 3;
    textExpectInside($decorated, textGrow($plain, $margin), 'the decorated text around the plain one');
})->with('backends', [Position::TOP_LEFT, Position::CENTER, Position::BOTTOM_RIGHT], [0, 30], 'decorations');

it('draws every decoration of a text that fits a box in its colour', function ($backend, int $angle, bool $stroke, bool $shadow, bool $background) {
    prepare($this, '_', $backend);

    $image = Image::canvas(400, 400, Color::white(), $backend)
        ->fitText('Hello World', new Size(250, 100, new Point(75, 150)), fn (Text $text) => textDecorate(
            $text->size(TEXT_SIZE)->fit(min: TEXT_SIZE, max: TEXT_SIZE)->align(Position::CENTER)->angle($angle),
            $stroke,
            $shadow,
            $background
        ));

    textExpectLayers($image, $stroke, $shadow, $background);
})->with('backends', 'angles', 'decorations');

it('draws the shadow of a text that fits a box under the stroke of every line', function ($backend, int $angle) {
    prepare($this, '_', $backend);

    $image = Image::canvas(500, 400, Color::white(), $backend)
        ->fitText("Hello\nWorld", new Size(300, 200, new Point(100, 100)), fn (Text $text) => $text->size(TEXT_SIZE)
            ->fit(min: TEXT_SIZE, max: TEXT_SIZE)
            ->interline(0.8) // the lines touch: the shadow of the first one is under the stroke of the second
            ->align(Position::CENTER)
            ->angle($angle)
            ->color(Color::rgb(255, 0, 0))
            ->stroke(3, Color::rgb(0, 0, 255))
            ->shadow(1, 1, Color::rgb(0, 255, 0)));

    expect(textCountColor($image, Color::rgb(0, 255, 0), 30))->toBeLessThanOrEqual(5);
})->with('backends', [0, 30]);

it('turns every line of a text that fits a box around the start of its baseline', function ($backend, int $angle) {
    prepare($this, '_', $backend);

    $ink = fn (int $angle) => textInk(Image::canvas(700, 600, backend: $backend)
        ->fitText('Hello World', new Size(300, 100, new Point(300, 250)), fn (Text $text) => $text->size(TEXT_SIZE)
            ->fit(min: TEXT_SIZE, max: TEXT_SIZE)
            ->baselinePosition(0.5)
            ->angle($angle)));

    [$left, $top, $right, $bottom] = $ink($angle);
    // the line is at the top of the box, and its baseline starts on the left of the box, half way down the line
    [$startX, $startY] = [300, 250 + (int) round(1.25 * TEXT_SIZE * 0.5)];
    [$straightLeft, , $straightRight] = $ink(0);
    $length = $straightRight - $straightLeft;
    $radians = deg2rad($angle);

    // the end of the baseline, turned counter-clockwise around its start
    $endX = $startX + $length * cos($radians);
    $endY = $startY - $length * sin($radians);

    expect(min($left, $right))->toBeLessThanOrEqual((int) min($startX, $endX) + 6)
        ->and(max($left, $right))->toBeGreaterThanOrEqual((int) max($startX, $endX) - 6)
        ->and($top)->toBeLessThanOrEqual((int) min($startY, $endY) + 6)
        ->and($bottom)->toBeGreaterThanOrEqual((int) max($startY, $endY) - 6);
})->with('backends', [30, 90, -45, 180]);

it('moves the lines of a text that fits a box with the baseline position', function ($backend) {
    prepare($this, '_', $backend);

    $top = function (float $position) use ($backend) {
        [, $top] = textInk(Image::canvas(400, 300, backend: $backend)
            ->fitText('Hello', new Size(300, 200, new Point(50, 50)), fn (Text $text) => $text->size(TEXT_SIZE)
                ->fit(min: TEXT_SIZE, max: TEXT_SIZE)
                ->baselinePosition($position)));

        return $top;
    };

    // the line is 1.25 times the font size: the baseline goes up a fraction of it
    $lineHeight = 1.25 * TEXT_SIZE;
    expect($top(0.0) - $top(0.2))->toBeBetween(0.2 * $lineHeight - 2, 0.2 * $lineHeight + 2)
        ->and($top(0.0) - $top(0.5))->toBeBetween(0.5 * $lineHeight - 2, 0.5 * $lineHeight + 2);
})->with('backends');

it('spaces the lines of a text that fits a box with its interline', function ($backend, Position $align) {
    prepare($this, '_', $backend);

    $height = function (?float $interline) use ($backend, $align) {
        [, $top, , $bottom] = textInk(Image::canvas(400, 500, backend: $backend)
            ->fitText("H\nH\nH", new Size(300, 400, new Point(50, 50)), function (Text $text) use ($align, $interline) {
                $text->size(TEXT_SIZE)->fit(min: TEXT_SIZE, max: TEXT_SIZE)->align($align);
                if ($interline !== null) {
                    $text->interline($interline);
                }
            }));

        return $bottom - $top;
    };

    // the lines of the same letter are as far apart as the line height: the ink grows by two gaps
    expect($height(2.0) - $height(1.0))->toBeBetween(2 * TEXT_SIZE - 3, 2 * TEXT_SIZE + 3)
        // 1.25 by default, as gd-text
        ->and($height(null) - $height(1.0))->toBeBetween(0.5 * TEXT_SIZE - 3, 0.5 * TEXT_SIZE + 3);
})->with('backends', [Position::TOP_LEFT, Position::CENTER, Position::BOTTOM_RIGHT]);

it('wraps a text that fits a box between words and on every kind of newline', function ($backend) {
    prepare($this, '_', $backend);

    $ink = fn (string $value, bool $wrap) => textInk(Image::canvas(800, 500, backend: $backend)
        ->fitText($value, new Size(300, 400, new Point(50, 50)), fn (Text $text) => $text->size(TEXT_SIZE)
            ->fit(min: TEXT_SIZE, max: TEXT_SIZE)
            ->wrap($wrap)));
    $lines = function (array $box) {
        // the line height of a capital is the font size and a quarter
        return (int) round(($box[3] - $box[1] + 0.25 * TEXT_SIZE) / (1.25 * TEXT_SIZE));
    };

    $long = 'Lorem ipsum dolor sit amet';
    $wrapped = $ink($long, true);
    $straight = $ink($long, false);

    expect($wrapped[2])->toBeLessThanOrEqual(352)
        ->and($lines($wrapped))->toBeGreaterThan(1)
        // at a fixed size the text overflows the box instead of wrapping
        ->and($straight[2])->toBeGreaterThan(400)
        ->and($lines($straight))->toBe(1)
        ->and($lines($ink("L\nL\r\nL\rL", false)))->toBe(4);
})->with('backends');

it('picks the size of a text that fits a box between the min and the max, in steps', function ($backend) {
    prepare($this, '_', $backend);

    $box = new Size(300, 100, new Point(50, 50));
    $ink = fn (Closure $style) => textInk(Image::canvas(400, 300, backend: $backend)
        ->fitText('Hello', $box, fn (Text $text) => $style($text)));
    $atSize = fn (int $size) => $ink(fn (Text $text) => $text->size($size)->fit(min: $size, max: $size));

    // without fit() the text only gets smaller: 12 fits, so it stays 12
    expect($ink(fn (Text $text) => $text->size(12)))->toBe($atSize(12))
        // too big for the box: smaller until it fits
        ->and($ink(fn (Text $text) => $text->size(200))[3])->toBeLessThanOrEqual(152)
        // with a max it grows up to the max
        ->and($ink(fn (Text $text) => $text->size(12)->fit(max: 30)))->toBe($atSize(30))
        // with a min it does not get smaller than the min, even if it overflows
        ->and($ink(fn (Text $text) => $text->size(200)->fit(min: 120)))->toBe($atSize(120));

    // in steps of 7 from 12, the largest size that fits
    $stepped = $ink(fn (Text $text) => $text->size(12)->fit(step: 7));
    $sizes = array_filter(range(12, 200, 7), fn (int $size) => $atSize($size) === $stepped);
    expect($sizes)->not->toBeEmpty();
    // the next step does not fit: the line is 1.25 times the size tall, or the text is wider than the box
    $size = array_values($sizes)[0];
    $next = $atSize($size + 7);
    expect(1.25 * ($size + 7) > 100 || $next[2] - $next[0] > 300)->toBeTrue();
})->with('backends');

it('draws a text that fits a box with an internal GD font', function (int $font, Position $align) {
    prepare($this, '_', SergiX44\ImageZen\Backend::GD);

    $image = Image::canvas(400, 300, backend: SergiX44\ImageZen\Backend::GD)
        ->fitText("Hello\nWorld", new Size(300, 200, new Point(50, 50)), fn (Text $text) => $text->font((string) $font)->align($align)->stroke(1, Color::blue()));

    textExpectInside(textInk($image), [48, 48, 352, 252], 'the text in the box');
})->with([1, 3, 5], 'alignments');

it('rejects a fit with a step or a min below 1', function (int $min, int $step) {
    (new SergiX44\ImageZen\Drivers\Gd\GdText('x'))->fit(min: $min, step: $step);
})->with([[0, 1], [1, 0], [-5, 1]])->throws(InvalidArgumentException::class);

// Snapshots: one per feature, the other options left at their defaults

dataset('text features', [
    'default' => ['default', fn (Text $text) => $text],
    'size' => ['size', fn (Text $text) => $text->size(48)],
    'color' => ['color', fn (Text $text) => $text->color(Color::red())],
    'align' => ['align', fn (Text $text) => $text->align(Position::CENTER)],
    'angle' => ['angle', fn (Text $text) => $text->angle(30)],
    'stroke' => ['stroke', fn (Text $text) => $text->stroke(2, Color::blue())],
    'background' => ['background', fn (Text $text) => $text->background(Color::yellow())],
    'shadow' => ['shadow', fn (Text $text) => $text->shadow(3, 3, Color::lime())],
    'interline' => ['interline', fn (Text $text) => $text->interline(2)],
]);

dataset('fit text features', [
    'default' => ['default', fn (Text $text) => $text],
    'size' => ['size', fn (Text $text) => $text->size(48)],
    'color' => ['color', fn (Text $text) => $text->color(Color::red())],
    'align' => ['align', fn (Text $text) => $text->align(Position::CENTER)],
    'angle' => ['angle', fn (Text $text) => $text->angle(30)],
    'stroke' => ['stroke', fn (Text $text) => $text->stroke(2, Color::blue())],
    'background' => ['background', fn (Text $text) => $text->background(Color::yellow())],
    'shadow' => ['shadow', fn (Text $text) => $text->shadow(3, 3, Color::lime())],
    'interline' => ['interline', fn (Text $text) => $text->interline(2)],
    // wrapping shows only on a line too long for the box
    'wrap' => ['wrap', fn (Text $text) => $text->wrap(), "Hello World and more words\nnew line"],
    'fit' => ['fit', fn (Text $text) => $text->fit(max: 48)],
    'baseline position' => ['baseline_position', fn (Text $text) => $text->baselinePosition(0.5)],
]);

it('matches the snapshot of every text feature', function ($backend, string $feature, Closure $style) {
    [$out, $expected] = prepare($this, "text_feature_$feature", $backend);

    // the default size is 12: a larger one shows the features better, except the size itself
    Image::canvas(300, 200, Color::white(), $backend)
        ->text("Hello\nWorld", 100, 80, fn (Text $text) => $style($text->size(24)))
        ->save($out);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('backends', 'text features');

it('matches the snapshot of every feature of a text that fits a box', function ($backend, string $feature, Closure $style, string $content = "Hello World\nnew line") {
    [$out, $expected] = prepare($this, "fit_text_feature_$feature", $backend);

    // the text fits the box at the size it starts from, unless a feature changes that
    Image::canvas(300, 200, Color::white(), $backend)
        ->rectangle(40, 40, 260, 160, fn ($rectangle) => $rectangle->border(1, Color::fuchsia()))
        ->fitText($content, new Size(220, 120, new Point(40, 40)), fn (Text $text) => $style($text->size(24)))
        ->save($out);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('backends', 'fit text features');

it('matches the snapshot of a text with an internal GD font', function (bool $fit) {
    $backend = SergiX44\ImageZen\Backend::GD;
    [$out, $expected] = prepare($this, $fit ? 'fit_text_feature_gd_font' : 'text_feature_gd_font', $backend);

    $image = Image::canvas(300, 200, Color::white(), $backend);
    $style = fn (Text $text) => $text->font('5');
    $fit
        ? $image->rectangle(40, 40, 260, 160, fn ($rectangle) => $rectangle->border(1, Color::fuchsia()))
            ->fitText("Hello World\nnew line", new Size(220, 120, new Point(40, 40)), $style)
        : $image->text("Hello\nWorld", 100, 80, $style);

    $image->save($out);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with(['text' => [false], 'fitText' => [true]]);

it('matches the snapshot of a text with kerning, in ImageMagick', function (bool $fit) {
    $backend = SergiX44\ImageZen\Backend::IMAGICK;
    [$out, $expected] = prepare($this, $fit ? 'fit_text_feature_kerning' : 'text_feature_kerning', $backend);

    $image = Image::canvas(300, 200, Color::white(), $backend);
    $style = fn (SergiX44\ImageZen\Drivers\Imagick\ImagickText $text) => $text->size(24)->kerning(4);
    $fit
        ? $image->rectangle(40, 40, 260, 160, fn ($rectangle) => $rectangle->border(1, Color::fuchsia()))
            ->fitText("Hello World\nnew line", new Size(220, 120, new Point(40, 40)), $style)
        : $image->text("Hello\nWorld", 100, 80, $style);

    $image->save($out);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with(['text' => [false], 'fitText' => [true]]);
