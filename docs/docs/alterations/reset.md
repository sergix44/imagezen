---
sidebar_position: 55
_modified_: true
---
# `reset()`

```php
->reset([?string $name = null]): SergiX44\ImageZen\Image
```

Restore a snapshot of the image.

## Parameters

- `?string $name`: The snapshot name, if null the last snapshot will be restored.


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->backup()
    ->greyscale()
    ->backup('grey')
    ->blur(10);

$image->reset('grey'); // back to the greyscale image, before the blur
$image->reset(); // back to the last unnamed snapshot, the original image
```
