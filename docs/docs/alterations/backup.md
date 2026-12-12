---
sidebar_position: 54
_modified_: true
---
# `backup()`

```php
->backup([?string $name = null]): SergiX44\ImageZen\Image
```

Store a snapshot of the image for future restoration.

## Parameters

- `?string $name`: The snapshot name.


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->backup() // an unnamed snapshot
    ->greyscale()
    ->backup('grey') // a named snapshot
    ->blur(10);
```
