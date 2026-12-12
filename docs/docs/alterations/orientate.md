---
sidebar_position: 51
_modified_: true
---
# `orientate()`

```php
->orientate(): SergiX44\ImageZen\Image
```

Rotate and flip the image as its Exif orientation says, so it is shown upright.

## Parameters

_This method has no parameters._

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/photo.jpg')
    ->orientate(); // a photo taken with the camera turned is now upright
```
