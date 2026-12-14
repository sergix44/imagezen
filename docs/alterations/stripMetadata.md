# `stripMetadata()`

> Save the image without metadata: no Exif, IPTC or XMP data, comments or color profile. Use it to remove the camera
> model, the GPS position or the author before publishing a photo.

# `stripMetadata()`

```php
->stripMetadata(): SergiX44\ImageZen\Image
```

Imagick and libvips keep the metadata of the loaded file when they save an image, so `stripMetadata()` is what
removes it. GD never writes metadata, so with GD the files are the same with or without it, except that GD always
writes a `CREATOR: gd-jpeg` comment in JPEG files, which says nothing about the photo.

- The orientation is metadata too: a photo taken with the camera turned looks sideways once it is gone. Call
  [`orientate()`](https://sergix44.github.io/imagezen/docs/alterations/orientate.md) to turn the photo upright, before or after `stripMetadata()`.
- The color profile goes too, so colors can look a little different in a photo that was not in sRGB, such as one
  taken in Display P3. GD never keeps it either.
- It changes what `save()`, `stream()`, `base64()` and `response()` write. [`metadata()`](https://sergix44.github.io/imagezen/docs/alterations/metadata.md),
  [`exif()`](https://sergix44.github.io/imagezen/docs/alterations/exif.md) and [`iptc()`](https://sergix44.github.io/imagezen/docs/alterations/iptc.md) read the original file, so they still return its data.

## Parameters

_This method has no parameters._

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;

Image::make('path/to/photo.jpg')
    ->orientate()     // keep the photo upright without its Exif orientation
    ->stripMetadata() // no camera, GPS position or author in the saved file
    ->save('public/photo.jpg', Format::JPG);
```
