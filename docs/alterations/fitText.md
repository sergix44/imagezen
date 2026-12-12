# `fitText()`

> Write text to the image and fit it into the given dimensions.

# `fitText()`

```php
->fitText(string $text, SergiX44\ImageZen\Draws\Size $size, [?Closure $callback = null]): SergiX44\ImageZen\Image
```

The text starts at the size set in the callback and gets smaller until both its width and height fit the box,
down to a size of 1.

The box is a `Size` whose pivot point is its top-left corner. See [Drawing text and shapes](https://sergix44.github.io/imagezen/docs/drawing.md#text) for
the options of the callback.

## Parameters

- `string $text`: The text to write to the image
- `SergiX44\ImageZen\Draws\Size $size`: The size to fit the text into
- `?Closure $callback`: A callback that is passed an instance of SergiX44\ImageZen\Draws\Text

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Draws\Text;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Point;

$image = Image::make('path/to/image.jpg')
    ->fitText('Hello World!', new Size(200, 50, new Point(10, 10)), function (Text $text) {
        $text->size(72) // the largest size to try
            ->color(Color::white());
    }); // writes the text in the 200x50 box at (10, 10), shrinking it until it fits
```
