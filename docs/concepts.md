# Core concepts

> How ImageZen works - the Image object, coordinates, positions and anchors, resize constraints, snapshots, cloning and memory.

## The `Image` object

Every operation goes through an instance of `SergiX44\ImageZen\Image`. It wraps the native image of its backend: a
`GdImage`, an `Imagick` object or a `Jcupitt\Vips\Image`.

- Methods that change the image change it in place and return the same instance.
- Getters, such as `width()` or `pickColor()`, return a value.
- `getCore()` returns the native image, for anything ImageZen does not cover. `getDriver()` returns the driver of the
  backend in use.

You can also pass a native image to `Image::make()`: the backend is picked from its class.

```php
use SergiX44\ImageZen\Image;

$image = Image::make(imagecreatefrompng('logo.png')); // uses GD
$image = Image::make(new Imagick('logo.png'));        // uses Imagick
```

Each method is an *alteration*: a class registered on the image under a name. Calling `$image->blur(10)` runs
`$image->alterate('blur', 10)`, which finds the `blur` alteration and runs the implementation of the current backend.
This is also how you [add your own methods](https://sergix44.github.io/imagezen/docs/extend.md).

## Coordinates

Coordinates are in pixels. The origin `(0, 0)` is the top-left corner of the image, `x` grows to the right and `y`
grows downwards.

```php
$image->crop(300, 200, 50, 100); // a 300x200 area whose top-left corner is at x=50, y=100
$image->pixel(Color::red(), 0, 0); // the top-left pixel
```

## Positions

`SergiX44\ImageZen\Draws\Position` names a point of a rectangle. Some cases are aliases of each other:

| Point            | Cases                                   |
|------------------|-----------------------------------------|
| Top-left corner  | `Position::TOP_LEFT`                    |
| Middle of top    | `Position::TOP`, `Position::TOP_MIDDLE` |
| Top-right corner | `Position::TOP_RIGHT`                   |
| Middle of left   | `Position::LEFT`, `Position::CENTER_LEFT` |
| Center           | `Position::CENTER`, `Position::CENTER_MIDDLE` |
| Middle of right  | `Position::RIGHT`, `Position::CENTER_RIGHT` |
| Bottom-left      | `Position::BOTTOM_LEFT`                 |
| Middle of bottom | `Position::BOTTOM`, `Position::BOTTOM_MIDDLE` |
| Bottom-right     | `Position::BOTTOM_RIGHT`                |

Positions do a slightly different job depending on the method:

| Method                                              | What the position decides                                    |
|-----------------------------------------------------|--------------------------------------------------------------|
| [`insert()`](https://sergix44.github.io/imagezen/docs/alterations/insert.md)              | Where the inserted image goes. Its `x` and `y` are offsets from that point. |
| [`fit()`](https://sergix44.github.io/imagezen/docs/alterations/fit.md)                    | Which part of the image is kept when it is cropped.          |
| [`resizeCanvas()`](https://sergix44.github.io/imagezen/docs/alterations/resizeCanvas.md)  | Where the current image sits on the new canvas.              |
| [`text()`](https://sergix44.github.io/imagezen/docs/alterations/text.md)                  | Which point of the text box is placed at the given `x`, `y`. |
| [`trim()`](https://sergix44.github.io/imagezen/docs/alterations/trim.md)                  | Which sides are trimmed: `TOP`, `RIGHT`, `BOTTOM` and `LEFT`. |

### Offsets

`insert()` moves the inserted image away from the edge named by the position, towards the middle. With a center
position, the offsets move it right and down.

```php
use SergiX44\ImageZen\Draws\Position;

$photo->insert($watermark, Position::BOTTOM_RIGHT, 20, 20); // 20px from the right and from the bottom edge
$photo->insert($watermark, Position::TOP_LEFT, 20, 20);     // 20px from the left and from the top edge
```

## Resize constraints

`resize()`, `widen()`, `heighten()` and `fit()` take an optional callback that receives a
`SergiX44\ImageZen\Draws\Constraint`. Call its methods to limit the resize:

- `aspectRatio()`: keep the proportions. The image becomes as large as possible within the given width and height.
- `upsize()`: never make the image larger than it is. Use it to create thumbnails without blowing up small images.

```php
use SergiX44\ImageZen\Draws\Constraint;

$image->resize(800, 800, function (Constraint $constraint) {
    $constraint->aspectRatio();
    $constraint->upsize();
});
```

Without constraints, `resize(800, 800)` stretches the image to exactly 800x800. `widen()` and `heighten()` always keep
the aspect ratio.

## Snapshots

`backup()` stores a copy of the current image, and `reset()` brings it back. Snapshots can be named:

```php
$image = Image::make('photo.jpg')
    ->backup()               // an unnamed snapshot of the original
    ->greyscale()
    ->backup('grey');        // a named snapshot

$image->blur(10)->save('grey-blurred.jpg');
$image->reset('grey');       // back to the greyscale image
$image->reset();             // back to the last unnamed snapshot: the original
```

- Unnamed snapshots work as a stack: `reset()` restores the last one taken.
- `reset()` removes the snapshot it restores, so each snapshot can be restored once. Take a new `backup()` to restore
  it again.
- `reset()` throws an `InvalidArgumentException` when the snapshot does not exist.
- [`switchTo()`](https://sergix44.github.io/imagezen/docs/alterations/switchTo.md) discards every snapshot.

## Copies and memory

`clone` makes an independent copy, so you can make several versions of one image:

```php
$original = Image::make('photo.jpg');

$large = (clone $original)->widen(1600);
$thumb = (clone $original)->fit(200, 200);
```

PHP frees an image when the last reference to it goes away. To free a large image earlier, call `destroy()`: the
image cannot be used afterwards.
