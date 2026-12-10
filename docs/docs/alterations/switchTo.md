---
sidebar_position: 53
_modified_: true
---
# `switchTo()`

```php
->switchTo(SergiX44\ImageZen\Backend $backend): SergiX44\ImageZen\Image
```
Convert the image to another backend.

The image is copied to the new backend as a lossless PNG, its snapshots are dropped.
See [Supported Formats](/docs/supported-formats#switching-backends-on-the-fly).

## Parameters

- `SergiX44\ImageZen\Backend $backend`: The backend to switch to.


## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg') // loaded with GD
    ->switchTo(Backend::VIPS); // continue with libvips
```
