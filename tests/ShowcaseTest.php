<?php

use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Draws\Flip;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Draws\Text;
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Circle;
use SergiX44\ImageZen\Shapes\Ellipse;
use SergiX44\ImageZen\Shapes\Line;
use SergiX44\ImageZen\Shapes\Point;
use SergiX44\ImageZen\Shapes\Polygon;
use SergiX44\ImageZen\Shapes\Rectangle;

/*
 * A board of every feature of the library, drawn by the library itself: a grid of cards, each with an example and a
 * caption under it. It is a snapshot of the whole library at once, and a picture of what it can do.
 */

const SHOWCASE_COLUMNS = 6;
const SHOWCASE_DEMO_WIDTH = 200;
const SHOWCASE_DEMO_HEIGHT = 150;
const SHOWCASE_PADDING = 10;
const SHOWCASE_CAPTION_HEIGHT = 64;
const SHOWCASE_GAP = 24;
const SHOWCASE_MARGIN = 40;
const SHOWCASE_HEADER = 110;

/**
 * Every feature: its name, a description and a function that draws its example, at most 200 × 150.
 *
 * @return list<array{string, string, Closure(Backend): Image}>
 */
function showcaseFeatures(): array
{
    $fruit = fn (Backend $backend) => Image::make(__DIR__ . '/Images/fruit_tray.gif', $backend)->fit(SHOWCASE_DEMO_WIDTH, SHOWCASE_DEMO_HEIGHT);
    $baboon = fn (Backend $backend) => Image::make(__DIR__ . '/Images/baboon.png', $backend);
    $blank = fn (Backend $backend) => Image::canvas(SHOWCASE_DEMO_WIDTH, SHOWCASE_DEMO_HEIGHT, Color::from('#f4f1ea'), $backend);

    return [
        ['make()', 'Load an image from a file, a URL, a string or a stream', $fruit],
        ['resize(120, 90)', 'Scale to a width and a height', fn ($backend) => $fruit($backend)->resize(120, 90)],
        ['crop(110, 90, 50, 30)', 'Cut a rectangle out of the image', fn ($backend) => $fruit($backend)->crop(110, 90, 50, 30)],
        ['fit(110, 150)', 'Crop and resize to fill a size', fn ($backend) => $baboon($backend)->fit(110, 150)],
        ['widen(90)', 'Resize to a width, keeping the ratio', fn ($backend) => $fruit($backend)->widen(90)],
        ['resizeCanvas(20, 20, relative)', 'Grow the canvas around the image', fn ($backend) => $fruit($backend)->resize(160, 110)->resizeCanvas(30, 30, Position::CENTER, true, Color::from('#e0457b'))],
        ['rotate(30)', 'Turn counter-clockwise, filling the corners', fn ($backend) => $baboon($backend)->resize(110, 110)->rotate(30, Color::from('#f4f1ea'))],
        ['flip(HORIZONTAL)', 'Mirror left to right', fn ($backend) => $baboon($backend)->resize(150, 150)->flip(Flip::HORIZONTAL)],
        ['flip(VERTICAL)', 'Mirror top to bottom', fn ($backend) => $fruit($backend)->flip(Flip::VERTICAL)],
        ['orientate()', 'Turn upright as the Exif orientation says', fn ($backend) => Image::make(__DIR__ . '/Images/orientation.jpg', $backend)->orientate()->resize(null, 140, fn ($c) => $c->aspectRatio())],
        ['trim()', 'Cut away the border of the same color', fn ($backend) => $fruit($backend)->resize(150, 110)->resizeCanvas(40, 30, Position::CENTER, true, Color::from('#2b6cb0'))->trim(SergiX44\ImageZen\Draws\TrimFrom::TOP_LEFT)],
        ['brightness(40)', 'Lighten or darken', fn ($backend) => $fruit($backend)->brightness(40)],
        ['contrast(60)', 'Raise or lower the contrast', fn ($backend) => $fruit($backend)->contrast(60)],
        ['gamma(1.8)', 'Correct the gamma', fn ($backend) => $fruit($backend)->gamma(1.8)],
        ['colorize(40, 0, -30)', 'Shift the red, green and blue', fn ($backend) => $fruit($backend)->colorize(40, 0, -30)],
        ['greyscale()', 'Turn into shades of grey', fn ($backend) => $fruit($backend)->greyscale()],
        ['invert()', 'Invert every color', fn ($backend) => $fruit($backend)->invert()],
        ['opacity(40)', 'Make the image see-through', fn ($backend) => $blank($backend)->fill(Image::make(__DIR__ . '/Images/tile.png', $backend))->insert($fruit($backend)->opacity(40))],
        ['limitColors(6)', 'Reduce the palette', fn ($backend) => $fruit($backend)->limitColors(6)],
        ['blur(6)', 'Soften the image', fn ($backend) => $fruit($backend)->blur(6)],
        ['heavyBlur(10)', 'A stronger, faster blur', fn ($backend) => $fruit($backend)->heavyBlur(10)],
        ['sharpen(60)', 'Bring out the details', fn ($backend) => $fruit($backend)->sharpen(60)],
        ['pixelate(10)', 'Blocks of a single color', fn ($backend) => $fruit($backend)->pixelate(10)],
        ['insert(image, BOTTOM_RIGHT)', 'Draw an image on top of another', fn ($backend) => $fruit($backend)->insert($baboon($backend)->resize(70, 70), Position::BOTTOM_RIGHT, 10, 10)],
        ['mask(image)', 'Keep only where the mask is white', fn ($backend) => $fruit($backend)->mask(Image::canvas(SHOWCASE_DEMO_WIDTH, SHOWCASE_DEMO_HEIGHT, Color::black(), $backend)->ellipse(180, 130, 100, 75, fn (Ellipse $e) => $e->background(Color::white())->border(0)), false)],
        ['fill(image)', 'Fill with a color or tile an image', fn ($backend) => $blank($backend)->fill(Image::make(__DIR__ . '/Images/tile.png', $backend)->resize(32, 32))],
        ['pixel(), line()', 'Single pixels and lines', function ($backend) use ($blank) {
            $image = $blank($backend);
            for ($i = 0; $i < 8; $i++) {
                $image->line(10 + $i * 25, 20, 190 - $i * 25, 130, fn (Line $line) => $line->color(Color::from(sprintf('#%02x50%02x', 40 + $i * 25, 220 - $i * 25))));
            }
            for ($x = 10; $x < 190; $x += 6) {
                $image->pixel(Color::black(), $x, 140);
            }

            return $image;
        }],
        ['rectangle()', 'Rectangles, filled and outlined', fn ($backend) => $blank($backend)
            ->rectangle(20, 20, 120, 100, fn (Rectangle $r) => $r->background(Color::from('#f6ad55'))->border(3, Color::from('#2d3748')))
            ->rectangle(80, 55, 180, 130, fn (Rectangle $r) => $r->background(Color::rgba(66, 153, 225, 0.6))->border(0))],
        ['circle(), ellipse()', 'Circles and ellipses', fn ($backend) => $blank($backend)
            ->circle(100, 65, 75, fn (Circle $c) => $c->background(Color::from('#48bb78'))->border(2, Color::from('#22543d')))
            ->ellipse(120, 60, 130, 95, fn (Ellipse $e) => $e->background(Color::rgba(237, 100, 166, 0.7))->border(0))],
        ['polygon()', 'Any closed shape through points', fn ($backend) => $blank($backend)
            ->polygon([100, 15, 125, 60, 180, 65, 135, 95, 150, 140, 100, 112, 50, 140, 65, 95, 20, 65, 75, 60], fn (Polygon $p) => $p->background(Color::from('#ecc94b'))->border(2, Color::from('#975a16')))],
        ['text()', 'Fonts, colors, stroke and shadow', fn ($backend) => $fruit($backend)
            ->text('ImageZen', 100, 75, fn (Text $t) => $t->size(36)->align(Position::CENTER)->color(Color::white())->stroke(2, Color::black())->shadow(3, 3, Color::rgba(0, 0, 0, 0.6)))],
        ['text(angle, background)', 'Turned text on a background', fn ($backend) => $blank($backend)
            ->text("Hello\nWorld", 100, 75, fn (Text $t) => $t->size(26)->align(Position::CENTER)->angle(20)->color(Color::from('#2d3748'))->background(Color::from('#fbd38d')))],
        ['fitText()', 'Wrap and fit text in a box', fn ($backend) => $blank($backend)
            ->rectangle(15, 15, 185, 135, fn (Rectangle $r) => $r->border(1, Color::from('#e0457b')))
            ->fitText('A caption that wraps and grows to fill its box', new Size(170, 120, new Point(15, 15)), fn (Text $t) => $t->size(10)->wrap()->fit(max: 40)->align(Position::CENTER)->color(Color::from('#2d3748')))],
        ['distort()', 'Lay an image in perspective on four corners', fn ($backend) => $blank($backend)
            ->distort($baboon($backend), new Point(40, 20), new Point(170, 10), new Point(185, 140), new Point(20, 125))],
        ['canvas()', 'A new image of any size and color', fn ($backend) => Image::canvas(160, 110, Color::from('#5a67d8'), $backend)],
        ['backup(), reset()', 'Go back to a saved state', fn ($backend) => $fruit($backend)->backup()->greyscale()->reset()->resize(100, 75)],
    ];
}

/**
 * Every feature of Text, one per card, the other options left at their defaults. The text() examples mark with a
 * cross the x, y they write at, the fitText() ones draw their box.
 *
 * @return list<array{string, string, Closure(Backend): Image}>
 */
function showcaseTextFeatures(Backend $backend): array
{
    $ink = Color::from('#2d3748');
    // a larger size than the default 12 shows the features better: only the size feature changes it
    $size = 24;

    $text = fn (Closure $style, string $value = "Hello\nWorld", int $x = 60, int $y = 70) => fn (Backend $backend) => Image::canvas(SHOWCASE_DEMO_WIDTH, SHOWCASE_DEMO_HEIGHT, Color::from('#f4f1ea'), $backend)
        ->line($x - 8, $y, $x + 8, $y, fn (Line $line) => $line->color(Color::from('#e0457b')))
        ->line($x, $y - 8, $x, $y + 8, fn (Line $line) => $line->color(Color::from('#e0457b')))
        ->text($value, $x, $y, fn (Text $t) => $style($t->size($size)->color($ink)));

    $fit = fn (Closure $style, string $value = "Hello World\nnew line") => fn (Backend $backend) => Image::canvas(SHOWCASE_DEMO_WIDTH, SHOWCASE_DEMO_HEIGHT, Color::from('#f4f1ea'), $backend)
        ->rectangle(20, 25, 180, 125, fn (Rectangle $r) => $r->border(1, Color::from('#e0457b')))
        ->fitText($value, new Size(160, 100, new Point(20, 25)), fn (Text $t) => $style($t->size($size)->color($ink)));

    // every alignment, each placing its own point of the text on a cross
    $alignments = function (Backend $backend) use ($ink) {
        $image = Image::canvas(SHOWCASE_DEMO_WIDTH, SHOWCASE_DEMO_HEIGHT, Color::from('#f4f1ea'), $backend);
        $positions = [
            [Position::TOP_LEFT, 'TL', 20, 30], [Position::TOP, 'T', 100, 30], [Position::TOP_RIGHT, 'TR', 180, 30],
            [Position::CENTER_LEFT, 'CL', 20, 75], [Position::CENTER, 'C', 100, 75], [Position::CENTER_RIGHT, 'CR', 180, 75],
            [Position::BOTTOM_LEFT, 'BL', 20, 120], [Position::BOTTOM, 'B', 100, 120], [Position::BOTTOM_RIGHT, 'BR', 180, 120],
        ];
        foreach ($positions as [$align, $label, $x, $y]) {
            $image->circle(5, $x, $y, fn (Circle $c) => $c->background(Color::from('#e0457b'))->border(0))
                ->text($label, $x, $y, fn (Text $t) => $t->size(18)->color($ink)->align($align));
        }

        return $image;
    };

    $features = [
        ['text()', 'The defaults: the first baseline starts on x, y', $text(fn (Text $t) => $t)],
        ['size(40)', 'Font size in pixels', $text(fn (Text $t) => $t->size(40), "Hello\nWorld", 30, 65)],
        ['color(red)', 'Color of the letters', $text(fn (Text $t) => $t->color(Color::from('#e53e3e')))],
        ['align()', 'Which point of the text goes on x, y', $alignments],
        ['angle(30)', 'Turned counter-clockwise around x, y', $text(fn (Text $t) => $t->angle(30), "Hello\nWorld", 100, 75)],
        ['stroke(2, blue)', 'An outline around the letters', $text(fn (Text $t) => $t->stroke(2, Color::from('#3182ce')))],
        ['background(yellow)', 'A rectangle behind every line', $text(fn (Text $t) => $t->background(Color::from('#fbd38d')))],
        ['shadow(3, 3)', 'A copy of the text, offset under it', $text(fn (Text $t) => $t->shadow(3, 3, Color::from('#a0aec0')))],
        ['interline(2)', 'The space between the lines', $text(fn (Text $t) => $t->interline(2), "Hello\nWorld", 60, 50)],
    ];

    if ($backend === Backend::GD) {
        $features[] = ['font(\'5\')', 'One of the five fonts built into GD', $text(fn (Text $t) => $t->font('5'))];
    }
    if ($backend === Backend::IMAGICK) {
        $features[] = ['kerning(4)', 'The space between the letters, in ImageMagick', $text(fn (Text $t) => $t->kerning(4))];
    }

    return [
        ...$features,
        ['fitText()', 'Smaller until it fits the box', $fit(fn (Text $t) => $t, "Hello World and more words\nnew line")],
        ['fitText(): align()', 'The lines aligned in the box', $fit(fn (Text $t) => $t->align(Position::CENTER))],
        ['fitText(): wrap()', 'Lines broken between words', $fit(fn (Text $t) => $t->wrap(), "Hello World and more words\nnew line")],
        ['fitText(): fit(max: 48)', 'Bigger as long as it fits', $fit(fn (Text $t) => $t->fit(max: 48))],
        ['fitText(): fit(min: 28)', 'Never smaller than the min', $fit(fn (Text $t) => $t->fit(min: 28), "Hello World and more words\nnew line")],
        ['fitText(): interline(2)', 'The height of the lines', $fit(fn (Text $t) => $t->interline(2))],
        ['fitText(): baselinePosition(0.5)', 'Where the baseline sits in its line', $fit(fn (Text $t) => $t->baselinePosition(0.5))],
        ['fitText(): angle(20)', 'Every line turned on its baseline', $fit(fn (Text $t) => $t->angle(20))],
    ];
}

/**
 * Draw a board: a title, and a grid of cards with an example and a caption each.
 *
 * @param list<array{string, string, Closure(Backend): Image}> $features
 */
function showcaseBoard(Backend $backend, string $title, string $subtitle, array $features, int $columns = SHOWCASE_COLUMNS): Image
{
    $rows = (int) ceil(count($features) / $columns);
    $cardWidth = SHOWCASE_DEMO_WIDTH + 2 * SHOWCASE_PADDING;
    $cardHeight = SHOWCASE_DEMO_HEIGHT + SHOWCASE_CAPTION_HEIGHT + 2 * SHOWCASE_PADDING;
    $width = 2 * SHOWCASE_MARGIN + $columns * $cardWidth + ($columns - 1) * SHOWCASE_GAP;
    $height = SHOWCASE_HEADER + SHOWCASE_MARGIN + $rows * $cardHeight + ($rows - 1) * SHOWCASE_GAP;

    $board = Image::canvas($width, $height, Color::from('#e8e8ec'), $backend)
        ->text($title, SHOWCASE_MARGIN, 62, fn (Text $t) => $t->size(44)->color(Color::from('#1a202c')))
        ->text("$subtitle, drawn with {$backend->name()}", SHOWCASE_MARGIN, 92, fn (Text $t) => $t->size(18)->color(Color::from('#718096')));

    foreach ($features as $i => [$name, $description, $demo]) {
        $left = SHOWCASE_MARGIN + ($i % $columns) * ($cardWidth + SHOWCASE_GAP);
        $top = SHOWCASE_HEADER + intdiv($i, $columns) * ($cardHeight + SHOWCASE_GAP);

        // the card, with the area of the example
        $board->rectangle($left, $top, $left + $cardWidth - 1, $top + $cardHeight - 1, fn (Rectangle $r) => $r->background(Color::white())->border(1, Color::from('#cbd5e0')))
            ->rectangle(
                $left + SHOWCASE_PADDING,
                $top + SHOWCASE_PADDING,
                $left + SHOWCASE_PADDING + SHOWCASE_DEMO_WIDTH - 1,
                $top + SHOWCASE_PADDING + SHOWCASE_DEMO_HEIGHT - 1,
                fn (Rectangle $r) => $r->background(Color::from('#f7fafc'))->border(0)
            );

        // the example, centered in its area
        $example = $demo($backend);
        $board->insert(
            $example,
            Position::TOP_LEFT,
            $left + SHOWCASE_PADDING + intdiv(SHOWCASE_DEMO_WIDTH - $example->width(), 2),
            $top + SHOWCASE_PADDING + intdiv(SHOWCASE_DEMO_HEIGHT - $example->height(), 2)
        );

        // the caption: the method, and what it does
        $captionTop = $top + 2 * SHOWCASE_PADDING + SHOWCASE_DEMO_HEIGHT;
        $board->fitText($name, new Size(SHOWCASE_DEMO_WIDTH, 22, new Point($left + SHOWCASE_PADDING, $captionTop)), fn (Text $t) => $t->size(16)->color(Color::from('#1a202c'))->align(Position::CENTER))
            ->fitText($description, new Size(SHOWCASE_DEMO_WIDTH, 38, new Point($left + SHOWCASE_PADDING, $captionTop + 24)), fn (Text $t) => $t->size(13)->color(Color::from('#718096'))->align(Position::CENTER)->wrap());
    }

    return $board;
}

it('draws a board of every feature', function ($backend) {
    // a JPEG keeps the snapshot of a board of photos small
    [$out, $expected] = prepare($this, 'showcase', $backend, 'jpg');

    showcaseBoard($backend, 'ImageZen', 'Every feature', showcaseFeatures())->save($out, Format::JPG, 85);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('backends');

it('draws a board of every text feature', function ($backend) {
    [$out, $expected] = prepare($this, 'showcase_text', $backend, 'jpg');

    showcaseBoard($backend, 'Text', 'Every feature of text() and fitText()', showcaseTextFeatures($backend), 6)->save($out, Format::JPG, 85);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('backends');
