# `fitText()`

> Write text to the image and fit it into the given dimensions.

# `fitText()`

```php
->fitText(string $text, SergiX44\ImageZen\Draws\Size $size, [?Closure $callback = null]): SergiX44\ImageZen\Image
```

The text starts at the size set in the callback and gets smaller until both its width and height fit the box,
down to a size of 1. `fit()` changes the range of sizes, and lets the text grow too.

The box is a `Size` whose pivot point is its top-left corner. The text is split into lines on newlines and, with
`wrap()`, between the words that would overflow the width of the box; a word wider than the box stays on its own line.
Every line is `interline` times the font size tall (1.25 unless set), and its baseline is `baselinePosition` of the
line height above the bottom of the line. The alignment places the block of lines in the box, and each line in the
block: with `Position::CENTER` the lines are centered horizontally and the block vertically. With an angle, every line
turns around the start of its baseline. The shadow is drawn under the stroke of every line, and the background fills
each line.

On top of the [text options](https://sergix44.github.io/imagezen/docs/drawing.md#text-options), the callback takes:

| Method                                               | Default        | Effect                                                                                   |
|------------------------------------------------------|----------------|------------------------------------------------------------------------------------------|
| `interline(float $interline)`                        | `1.25`         | Height of each line, as a multiple of the font size.                                      |
| `baselinePosition(float $position)`                  | `0.2`          | Where the baseline is in each line, as a fraction of the line height from its bottom.     |
| `wrap(bool $wrap = true)`                            | off            | Break lines between words that do not fit the width of the box.                           |
| `fit(int $min = 1, ?int $max = null, int $step = 1)` | from the size down to 1 | From the size set with `size()`, the largest size, in steps of `$step`, whose text fits the box, between `$min` and `$max`. Without `$max` the text grows as long as it fits. If it does not fit even at `$min`, it is written at `$min`. |

## Parameters

- `string $text`: The text to write to the image
- `SergiX44\ImageZen\Draws\Size $size`: The size to fit the text into
- `?Closure $callback`: A callback that is passed an instance of SergiX44\ImageZen\Draws\Text

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Draws\Text;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Point;

$image = Image::make('path/to/image.jpg')
    ->fitText('Hello World!', new Size(200, 50, new Point(10, 10)), function (Text $text) {
        $text->size(72) // the largest size to try
            ->color(Color::white());
    }); // writes the text in the 200x50 box at (10, 10), shrinking it until it fits

// a caption wrapped and centered in the box, as big as the box allows
$image->fitText('A caption that wraps on as many lines as it needs', new Size(472, 200, new Point(20, 20)), function (Text $text) {
    $text->size(12) // the size to start from
        ->color(Color::white())
        ->stroke(3, Color::black())
        ->shadow(4, 4, Color::black())
        ->align(Position::CENTER)
        ->wrap()
        ->fit(min: 8, max: 120);
});
```
