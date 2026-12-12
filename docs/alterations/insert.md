# `insert()`

> Insert another image on top of the current image.

# `insert()`

```php
->insert(SergiX44\ImageZen\Image $image, [SergiX44\ImageZen\Draws\Position $position = SergiX44\ImageZen\Draws\Position::CENTER], [?int $x = null], [?int $y = null]): SergiX44\ImageZen\Image
```

## Parameters

- `SergiX44\ImageZen\Image $image`: The image to insert
- `SergiX44\ImageZen\Draws\Position $position`: The position where the image should be placed
- `?int $x`: Horizontal offset from the position, towards the middle of the image
- `?int $y`: Vertical offset from the position, towards the middle of the image

The inserted image must use the same backend: call `switchTo()` on it first if needed. See
[Offsets](https://sergix44.github.io/imagezen/docs/concepts.md#offsets).

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$toInsert = Image::make('path/to/image.jpg');

$image = Image::make('path/to/image.jpg')
    ->insert($toInsert, \SergiX44\ImageZen\Draws\Position::TOP_RIGHT); // in the top-right corner

$image = Image::make('path/to/image.jpg')
    ->insert($toInsert, \SergiX44\ImageZen\Draws\Position::BOTTOM_RIGHT, 10, 10); // 10px from the bottom-right corner

```
