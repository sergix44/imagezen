---
sidebar_position: 27
_modified_: true
---
# `greyscale()`

```php
->greyscale(): SergiX44\ImageZen\Image
```

Convert the image to greyscale. The alpha channel is kept.

## Parameters

_This method has no parameters._

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->greyscale();

```
