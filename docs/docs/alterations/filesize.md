---
sidebar_position: 21
_modified_: true
---
# `filesize()`

```php
->filesize(): int
```

Get the image size in bytes.

GD and libvips return the size of the image encoded as PNG now. Imagick returns the size of the data the image was
loaded from.

## Parameters

_This method has no parameters._

## Returns

`int`: The image size in bytes

## Example

```php
use SergiX44\ImageZen\Image;

$filesize = Image::make('path/to/image.jpg')->filesize(); // filesize in bytes

```
