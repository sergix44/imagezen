# `crop()`

> Cut out a rectangular part of the image. Without `x` and `y`, the part is taken from the center of the image.

# `crop()`

```php
->crop(int $width, int $height, [?int $x = null], [?int $y = null]): SergiX44\ImageZen\Image
```

## Parameters

- `int $width`: The width of the crop
- `int $height`: The height of the crop
- `?int $x`: The x-coordinate of the top-left corner of the part to keep
- `?int $y`: The y-coordinate of the top-left corner of the part to keep

Pass both `x` and `y`, or neither.

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->crop(200, 200); // crop the image to 200x200 pixels, from the center
    
$image = Image::make('path/to/image.jpg')
    ->crop(200, 200, 0, 0); // crop the image to 200x200 pixels, from the top left corner

```
