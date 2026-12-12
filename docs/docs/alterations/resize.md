---
sidebar_position: 42
_modified_: true
---
# `resize()`

```php
->resize([?int $width = null], [?int $height = null], [?Closure $constraints = null]): SergiX44\ImageZen\Image
```

Resizes current image based on given width and/or height. To constraint the resize command, pass an optional Closure callback as third parameter.

## Parameters

- `?int $width`: The width to resize the image to
- `?int $height`: The height to resize the image to
- `?Closure $constraints`: A callback that is passed an instance of SergiX44\ImageZen\Draws\Constraint


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->resize(100, 100); // resize the image to 100x100 pixels
    
$image = Image::make('path/to/image.jpg')
    ->resize(null, 100); // set the height to 100 pixels, the width does not change
    
$image = Image::make('path/to/image.jpg')
    ->resize(100, null); // set the width to 100 pixels, the height does not change
    
$image = Image::make('path/to/image.jpg')
    ->resize(100, 100, function (\SergiX44\ImageZen\Draws\Constraint $constraints) {
        $constraints->aspectRatio(); // keep the aspect ratio
    }); // resize the image to fit in 100x100 pixels, keeping its aspect ratio

```
