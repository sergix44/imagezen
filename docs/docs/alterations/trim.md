---
sidebar_position: 47
_modified_: true
---
# `trim()`

```php
->trim([SergiX44\ImageZen\Draws\TrimFrom $base = SergiX44\ImageZen\Draws\TrimFrom::TOP_LEFT], [SergiX44\ImageZen\Draws\Position|array|null $away = null], [int $tolerance = 0], [int $feather = 0]): SergiX44\ImageZen\Image
```

Cut away borders of a single color, such as the white space around a scan.

The border color is read from the top-left or the bottom-right pixel, or is transparency with `TrimFrom::TRANSPARENT`.
The sides not listed in `$away` stay where they are. An image that is all border color is left as it is.

## Parameters

- `SergiX44\ImageZen\Draws\TrimFrom $base`: Where the border color comes from: `TrimFrom::TOP_LEFT` (default), `TrimFrom::BOTTOM_RIGHT` or `TrimFrom::TRANSPARENT`
- `SergiX44\ImageZen\Draws\Position|array|null $away`: The sides to trim: `Position::TOP`, `Position::RIGHT`, `Position::BOTTOM` and `Position::LEFT`, one or an array. Default is all four
- `int $tolerance`: How different from the border color a pixel can be and still be trimmed, from 0 (exact match) to 100
- `int $feather`: Pixels of border to keep around the content


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->trim(); // trim away all sides

$image = Image::make('path/to/logo.png')
    ->trim(SergiX44\ImageZen\Draws\TrimFrom::TRANSPARENT); // remove the transparent border

$image = Image::make('path/to/scan.jpg')
    ->trim(away: [SergiX44\ImageZen\Draws\Position::TOP, SergiX44\ImageZen\Draws\Position::BOTTOM], tolerance: 10, feather: 4); // top and bottom only, keep 4px

```
