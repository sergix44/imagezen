---
sidebar_position: 13
_modified_: true
---
# `circle()`

```php
->circle(int $diameter, int $x, int $y, [?Closure $callback = null]): SergiX44\ImageZen\Image
```

Draw a circle shape on the image.

## Parameters

- `int $diameter`: The diameter of the circle in pixels
- `int $x`: The x-coordinate of the center of the circle
- `int $y`: The y-coordinate of the center of the circle
- `?Closure $callback`: A callback that is passed an instance of SergiX44\ImageZen\Shapes\Circle


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Circle;
use SergiX44\ImageZen\Draws\Color;

$image = Image::make('path/to/image.jpg', Backend::IMAGICK)
    ->circle(100, 50, 50, function (Circle $draw) {
        $draw->background(Color::red());
        $draw->border(1, Color::black());
    }); // a red circle 100 pixels across, centered on (50, 50), with a 1 pixel black border

```
