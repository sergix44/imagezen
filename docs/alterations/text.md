# `text()`

> Write text to the image.

# `text()`

```php
->text(string $text, int $x, int $y, [?Closure $callback = null]): SergiX44\ImageZen\Image
```

With the default alignment and no angle, `x` and `y` are where the baseline of the first line starts: the text sits
above `y`. Set an alignment to place that point of the text at `x` and `y` instead. See
[Drawing text and shapes](https://sergix44.github.io/imagezen/docs/drawing.md#text) for every option of the callback.

## Parameters

- `string $text`: The text to write to the image
- `int $x`: The x-coordinate of the text's anchor point
- `int $y`: The y-coordinate of the text's anchor point
- `?Closure $callback`: A callback that is passed an instance of SergiX44\ImageZen\Draws\Text

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->text('The quick brown fox jumps over the lazy dog.', 0, 0, function (\SergiX44\ImageZen\Draws\Text $text) {
        $text->font('path/to/font.ttf');
        $text->size(24);
        $text->color(\SergiX44\ImageZen\Draws\Color::blue());
        $text->align(\SergiX44\ImageZen\Draws\Position::CENTER);
        $text->angle(45);
    });

```
