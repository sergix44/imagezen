# Drawing text and shapes

> Write text with fonts, alignment, rotation, outline, background and shadow, fit and wrap text into a box, and draw lines, rectangles, circles, ellipses and polygons.

Drawing methods take the shape's position, plus an optional callback that styles it. The callback receives an object
whose methods each return the object, so they can be chained.

## Text

```php
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Draws\Text;
use SergiX44\ImageZen\Image;

Image::canvas(1200, 630, Color::from('#1d2333'))
    ->text('Hello from ImageZen', 600, 315, function (Text $text) {
        $text->font('fonts/Inter-Bold.ttf')
            ->size(72)
            ->color(Color::white())
            ->align(Position::CENTER);
    })
    ->save('card.png');
```

### Text options

| Method                                      | Default                     | Effect                                             |
|---------------------------------------------|-----------------------------|----------------------------------------------------|
| `font(?string $path)`                       | Liberation Sans Regular     | Path to a TrueType or OpenType font file.          |
| `size(int $size)`                           | `12`                        | Font size in pixels.                               |
| `color(Color $color)`                       | `Color::black()`            | Text color.                                        |
| `align(Position $align)`                    | `Position::TOP_LEFT`        | Which point of the text is placed at `x`, `y`. See below. |
| `angle(int $angle)`                         | `0`                         | Rotation in degrees, counter-clockwise.            |
| `stroke(float $width, ?Color $color)`       | none                        | An outline around the letters, white unless you pass a color. |
| `background(?Color $color)`                 | none                        | A filled rectangle behind each line, white unless you pass a color. |
| `shadow(int $x, int $y, ?Color $color)`     | none                        | A copy of the text offset by `x`, `y`, black unless you pass a color. |
| `interline(float $interline)`               | the font's default          | Line height of multi-line text, as a multiple of the font size. |

ImageZen ships with Liberation Sans Regular, so text works without any font installed.

### Where the text goes

With the default alignment and no angle, `x` and `y` are where the first line's **baseline** starts, as in GD's
`imagettftext()`: the letters sit above `y`. To place the top of the text at `y`, set an alignment explicitly.

Any other alignment, or any angle, places that point of the text box at `x`, `y`:

```php
// the center of the text on the center of the image
$image->text('Centered', intdiv($image->width(), 2), intdiv($image->height(), 2), function (Text $text) {
    $text->align(Position::CENTER);
});

// the top-right corner of the text 20 pixels from the top-right corner of the image
$image->text('Top right', $image->width() - 20, 20, function (Text $text) {
    $text->align(Position::TOP_RIGHT);
});
```

### Multi-line text

Split lines with `"\n"`. `interline()` changes the space between them:

```php
$image->text("First line\nSecond line", 40, 80, function (Text $text) {
    $text->size(32)->interline(1.5);
});
```

### Fitting text into a box

[`fitText()`](https://sergix44.github.io/imagezen/docs/alterations/fitText.md) writes text inside a box and makes it smaller until it fits, starting from the
size set in the callback. The box is a `SergiX44\ImageZen\Draws\Size` whose pivot is its top-left corner:

```php
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Shapes\Point;

$image->fitText($title, new Size(1000, 200, new Point(100, 80)), function (Text $text) {
    $text->size(96)->color(Color::white()); // the largest size to try
});
```

It also wraps the lines between words, aligns them in the box, and with `fit()` can make the text bigger as well as
smaller:

```php
$image->fitText($caption, new Size(1000, 300, new Point(100, 80)), function (Text $text) {
    $text->size(24)
        ->color(Color::white())
        ->stroke(2, Color::black())
        ->align(Position::CENTER) // the block in the middle of the box, every line centered
        ->wrap()
        ->fit(min: 12, max: 160);
});
```

## Shapes

| Method                                               | Draws                                                    | Callback receives |
|------------------------------------------------------|----------------------------------------------------------|-------------------|
| [`line($x1, $y1, $x2, $y2)`](https://sergix44.github.io/imagezen/docs/alterations/line.md) | A line between two points                                | `Shapes\Line`     |
| [`rectangle($x1, $y1, $x2, $y2)`](https://sergix44.github.io/imagezen/docs/alterations/rectangle.md) | A rectangle from its top-left to its bottom-right corner | `Shapes\Rectangle` |
| [`circle($diameter, $x, $y)`](https://sergix44.github.io/imagezen/docs/alterations/circle.md) | A circle centered on `x`, `y`                         | `Shapes\Circle`   |
| [`ellipse($width, $height, $x, $y)`](https://sergix44.github.io/imagezen/docs/alterations/ellipse.md) | An ellipse centered on `x`, `y`               | `Shapes\Ellipse`  |
| [`polygon($points)`](https://sergix44.github.io/imagezen/docs/alterations/polygon.md)      | A closed shape through the given points                  | `Shapes\Polygon`  |
| [`pixel($color, $x, $y)`](https://sergix44.github.io/imagezen/docs/alterations/pixel.md)   | A single pixel                                           | no callback       |

Rectangles, circles, ellipses and polygons take the same options:

| Method                               | Default                  | Effect                     |
|--------------------------------------|--------------------------|----------------------------|
| `background(Color $color)`           | `Color::transparent()`   | Fill color.                |
| `border(int $width, ?Color $color)`  | 1 pixel, black           | Outline. `border(0)` removes it. |

Lines take `width(int $width)` and `color(Color $color)`, 1 pixel and black by default. A line has no background:
calling `background()` on it throws an `InvalidArgumentException`.

```php
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Shapes\Circle;
use SergiX44\ImageZen\Shapes\Line;
use SergiX44\ImageZen\Shapes\Polygon;

$image
    ->circle(120, 200, 200, function (Circle $circle) {
        $circle->background(Color::from('#f7dcc4'))->border(0);
    })
    ->line(0, 300, 400, 300, function (Line $line) {
        $line->width(3)->color(Color::red());
    })
    ->polygon([[200, 40], [360, 340], [40, 340]], function (Polygon $polygon) {
        $polygon->background(Color::rgba(178, 58, 72, 0.5))->border(2, Color::white());
    });
```

Polygon points can be `[x, y]` pairs, `SergiX44\ImageZen\Shapes\Point` objects, or a flat list of coordinates:
`[200, 40, 360, 340, 40, 340]`. A polygon needs at least three points.
