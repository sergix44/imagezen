# `stream()`

> Get the image as stream.

# `stream()`

```php
->stream([SergiX44\ImageZen\Format $format = SergiX44\ImageZen\Format::PNG], [int $quality = 90]): Psr\Http\Message\StreamInterface
```

See [Backends and formats](https://sergix44.github.io/imagezen/docs/supported-formats.md#formats) for the formats each backend can write, and [Quality](https://sergix44.github.io/imagezen/docs/loading-and-saving.md#quality) for what `$quality` does.

## Parameters

- `SergiX44\ImageZen\Format $format`: The image format, default is PNG.
- `int $quality`: The image quality, default is 90, if supported by the format.

## Returns

`Psr\Http\Message\StreamInterface`: The image stream.

## Example

```php
use SergiX44\ImageZen\Image;

$stream = Image::make('path/to/image.jpg')->stream();

$stream = Image::make('path/to/image.jpg')
    ->stream(\SergiX44\ImageZen\Format::PNG); // save the image as PNG
    
$stream = Image::make('path/to/image.jpg')
    ->stream(\SergiX44\ImageZen\Format::JPG, 50); // save the image as JPG with a quality of 50

```
