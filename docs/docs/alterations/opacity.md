---
sidebar_position: 36
_modified_: true
---
# `opacity()`

```php
->opacity(int $transparency): SergiX44\ImageZen\Image
```

Change the opacity of the image.

## Parameters

- `int $transparency`: The opacity in percent, despite the parameter name: 100 leaves the image as it is, 0 makes it
  fully transparent


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->opacity(50); // half transparent

```
