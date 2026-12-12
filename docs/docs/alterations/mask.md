---
sidebar_position: 34
_modified_: true
---
# `mask()`

```php
->mask(SergiX44\ImageZen\Image $mask, bool $withAlpha): SergiX44\ImageZen\Image
```

Make parts of the image transparent, following another image.

The mask is resized to the size of the image: note that this resizes the mask image you pass in. It must use the same
backend as the image.

## Parameters

- `SergiX44\ImageZen\Image $mask`: The image to use as a mask
- `bool $withAlpha`: `true` to use the transparency of the mask. `false` to use its brightness: white keeps the image, black
  makes it transparent


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$mask = Image::make('path/to/mask.jpg');

$image = Image::make('path/to/image.jpg')
    ->mask($mask, false); // black areas of the mask become transparent

```
