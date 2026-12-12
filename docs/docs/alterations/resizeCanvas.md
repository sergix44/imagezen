---
sidebar_position: 43
_modified_: true
---
# `resizeCanvas()`

```php
->resizeCanvas(?int $width, ?int $height, [SergiX44\ImageZen\Draws\Position $anchor = SergiX44\ImageZen\Draws\Position::CENTER], [bool $relative = false], [?SergiX44\ImageZen\Draws\Color $background = null]): SergiX44\ImageZen\Image
```

Resize the boundaries of the current image to given width and height. An anchor can be defined to determine from what point of the image the resizing is going to happen. Set the mode to relative to add or subtract the given width or height to the actual image dimensions. You can also pass a background color for the emerging area of the image.

The image itself is not scaled: a larger canvas adds space around it, filled with the background color, and a
smaller one crops it. The anchor sets where the image sits on the new canvas.

## Parameters

- `?int $width`: The width of the new canvas, or `null` to keep the current width
- `?int $height`: The height of the new canvas, or `null` to keep the current height
- `SergiX44\ImageZen\Draws\Position $anchor`: Where the image sits on the new canvas, centered by default
- `bool $relative`: Add the width and height to the current size instead of setting it. A zero or negative value is also
  taken from the current size: `-20` makes the canvas 20 pixels smaller.
- `?SergiX44\ImageZen\Draws\Color $background`: The color of the added space, transparent by default


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Image;

// a 300x200 image on a 400x400 transparent canvas, centered
$image = Image::make('path/to/300x200.jpg')
    ->resizeCanvas(400, 400);

// 20 pixels of white added on every side: 340x240
$image = Image::make('path/to/300x200.jpg')
    ->resizeCanvas(40, 40, relative: true, background: Color::white());

// 100 pixels added at the bottom only: the image stays at the top
$image = Image::make('path/to/300x200.jpg')
    ->resizeCanvas(null, 300, Position::TOP);

// cut 50 pixels from the right: 250x200
$image = Image::make('path/to/300x200.jpg')
    ->resizeCanvas(-50, null, Position::LEFT);
```
