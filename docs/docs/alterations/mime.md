---
sidebar_position: 35
_modified_: true
---
# `mime()`

```php
->mime(): string
```
Get the image mime type.

## Parameters

_This method has no parameters._

## Returns

`string`: The mime type of the format the image was loaded from, image/png for a canvas

## Example

```php
use SergiX44\ImageZen\Image;

$mime = Image::make('path/to/image.jpg')->mime();

```
