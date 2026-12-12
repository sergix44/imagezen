---
sidebar_position: 23
_modified_: true
---
# `fit()`

```php
->fit(int $width, [?int $height = null], [?Closure $constraints = null], [SergiX44\ImageZen\Draws\Position $position = SergiX44\ImageZen\Draws\Position::CENTER]): SergiX44\ImageZen\Image
```

Resize and crop the image to exactly the given size, keeping its proportions: the image covers the whole area and
what sticks out is cut away.

## Parameters

- `int $width`: The width of the result
- `?int $height`: The height of the result, the same as the width when `null`
- `?Closure $constraints`: A callback that is passed an instance of SergiX44\ImageZen\Draws\Constraint
- `SergiX44\ImageZen\Draws\Position $position`: Which part of the image to keep, the center by default


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->fit(1200, 630); // exactly 1200x630, cropped around the center

$image = Image::make('path/to/image.jpg')
    ->fit(200, position: SergiX44\ImageZen\Draws\Position::TOP); // a 200x200 square, keeping the top

$image = Image::make('path/to/image.jpg')
    ->fit(100, 100, fn (\SergiX44\ImageZen\Draws\Constraint $constraint) => $constraint->upsize()); // never enlarge

```
