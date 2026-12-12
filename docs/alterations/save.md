# `save()`

> Save the image to a file.

# `save()`

```php
->save(string $path, [SergiX44\ImageZen\Format $format = SergiX44\ImageZen\Format::PNG], [int $quality = 90]): bool
```

:::warning
The format is not taken from the file extension: `save('photo.jpg')` writes PNG data. Always pass the format.
:::

See [Backends and formats](https://sergix44.github.io/imagezen/docs/supported-formats.md#formats) for the formats each backend can write, and [Quality](https://sergix44.github.io/imagezen/docs/loading-and-saving.md#quality) for what `$quality` does.

## Parameters

- `string $path`: The file path.
- `SergiX44\ImageZen\Format $format`: The image format, default is PNG.
- `int $quality`: The image quality, default is 90, if supported by the format.

## Returns

`bool`: True if the image was saved successfully, false otherwise.

## Example

```php
use SergiX44\ImageZen\Image;

$success = Image::make('path/to/image.jpg')
    ->save('path/to/image.png', \SergiX44\ImageZen\Format::PNG); // save the image as PNG
    
$success = Image::make('path/to/image.jpg')
    ->save('path/to/image.png', \SergiX44\ImageZen\Format::JPG, 50); // save the image as JPG with a quality of 50

```
