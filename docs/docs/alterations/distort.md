---
sidebar_position: 17
_modified_: true
---
# `distort()`

```php
->distort(SergiX44\ImageZen\Image $image, SergiX44\ImageZen\Shapes\Point $topLeft, SergiX44\ImageZen\Shapes\Point $topRight, SergiX44\ImageZen\Shapes\Point $bottomRight, SergiX44\ImageZen\Shapes\Point $bottomLeft): SergiX44\ImageZen\Image
```

Draw another image on top of the current image, stretched in perspective so its corners land on the given points.

Use it to put a picture or some text on a flat surface seen at an angle: a sign, a screen, a poster on a wall. The image
is warped as that surface would be: straight lines stay straight, and the far side gets smaller. Outside the four
corners, the current image is left untouched.

The corners must form a convex shape, in order: top-left, top-right, bottom-right, bottom-left. Otherwise it throws an
`InvalidArgumentException`. Corners outside the image are fine: only the part that falls on the image is drawn.

The distorted image must use the same backend as the current one: call `switchTo()` on it first if needed.

## Parameters

- `SergiX44\ImageZen\Image $image`: The image to draw
- `SergiX44\ImageZen\Shapes\Point $topLeft`: Where the top-left corner of the image goes
- `SergiX44\ImageZen\Shapes\Point $topRight`: Where the top-right corner of the image goes
- `SergiX44\ImageZen\Shapes\Point $bottomRight`: Where the bottom-right corner of the image goes
- `SergiX44\ImageZen\Shapes\Point $bottomLeft`: Where the bottom-left corner of the image goes


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Draws\Text;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Point;

// some text on a transparent canvas
$text = Image::canvas(600, 500)
    ->text('Hello!', 300, 250, function (Text $text) {
        $text->size(120)->color(Color::black())->align(Position::CENTER);
    });

// the corners of the sign, read from the photo
$image = Image::make('path/to/sign.jpg')
    ->distort($text, new Point(125, 221), new Point(456, 201), new Point(481, 477), new Point(151, 499));

// an image distorted on its own: draw it on a transparent canvas
$image = Image::canvas(200, 200)
    ->distort(Image::make('path/to/image.jpg'), new Point(30, 10), new Point(190, 40), new Point(170, 190), new Point(10, 150));

```
