---
sidebar_position: 19
_modified_: true
---
# `exif()`

```php
->exif([?string $key = null]): array|string|null
```

Retrieve the Exif data of the image, such as the camera model or the orientation.

The data is read from the file the image was loaded from, so it is only available for images loaded from a local
path. It needs PHP's `exif` extension: without it, `exif()` throws a `RuntimeException`.

## Parameters

- `?string $key`: The key to retrieve, such as `Model` or `Orientation`, or `null` to retrieve all of them

## Returns

`array|string|null`: All the data as an array, empty when the image has no Exif data, or the value of `$key`, `null`
when it is missing. A number read by key comes back as a string: `exif('FileSize')` is `"7791"`, while
`exif()['FileSize']` is `7791`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/photo.jpg');

$model = $image->exif('Model');             // "Pixel 9", or null when the photo has no camera model
$orientation = $image->exif('Orientation'); // "6": taken with the camera turned, see orientate()
$all = $image->exif();                      // ['FileName' => 'photo.jpg', 'Make' => '...', ...]
```
