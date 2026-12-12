# `switchTo()`

> Convert the image to another backend.

# `switchTo()`

```php
->switchTo(SergiX44\ImageZen\Backend $backend): SergiX44\ImageZen\Image
```

The image is copied to the new backend as a lossless PNG, and its snapshots are dropped. Switching to the backend
already in use does nothing. See [Switching backends](https://sergix44.github.io/imagezen/docs/supported-formats.md#switching-backends).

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
