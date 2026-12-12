---
sidebar_position: 4
_modified_: true
---
# `basePath()`

```php
->basePath(): ?string
```

Get the path of the file the image was loaded from. Images loaded from a URL, a data URI or a native
object, and canvases, return `null`.

## Parameters

_This method has no parameters._

## Returns

`?string`: The image path, or `null`.

## Example

```php
use SergiX44\ImageZen\Image;

$path = Image::make('path/to/image.jpg')->basePath();

```
