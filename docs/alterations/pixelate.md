# `pixelate()`

> Pixelate a given part of the image.

# `pixelate()`

```php
->pixelate(int $size): SergiX44\ImageZen\Image
```

## Parameters

- `int $size`: The size of each block, in pixels

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->pixelate(10); // pixelate the whole image

```
