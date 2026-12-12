---
sidebar_position: 14
_modified_: true
---
# `colorize()`

```php
->colorize(int $red, int $green, int $blue): SergiX44\ImageZen\Image
```

Alters the colors of the image using a colorize effect.

## Parameters

- `int $red`: How much to shift the red channel, from -100 to 100
- `int $green`: How much to shift the green channel, from -100 to 100
- `int $blue`: How much to shift the blue channel, from -100 to 100

Values outside the range throw an `InvalidArgumentException`.


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->colorize(80, 0, 0); // add red

$image = Image::make('path/to/image.jpg')
    ->colorize(0, 0, -50); // remove blue, so the image turns yellow

```
