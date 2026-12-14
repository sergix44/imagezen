# `metadata()`

> Retrieve all the metadata of the image at once: its Exif data, its IPTC data and its XMP packet.

# `metadata()`

```php
->metadata(): array
```

Like [`exif()`](https://sergix44.github.io/imagezen/docs/alterations/exif.md) and [`iptc()`](https://sergix44.github.io/imagezen/docs/alterations/iptc.md), it reads the file the image was loaded from, so it only works on
images loaded from a local path: for any other image every kind comes back empty. The changes you make to the image,
[`stripMetadata()`](https://sergix44.github.io/imagezen/docs/alterations/stripMetadata.md) included, do not change what it returns. It needs PHP's `exif` extension:
without it, `metadata()` throws a `RuntimeException`.

## Parameters

_This method has no parameters._

## Returns

`array`: always these three keys:

- `exif`: an array, what [`exif()`](https://sergix44.github.io/imagezen/docs/alterations/exif.md) returns. Empty when the file has no Exif data.
- `iptc`: an array, what [`iptc()`](https://sergix44.github.io/imagezen/docs/alterations/iptc.md) returns. Empty when the file has no IPTC data.
- `xmp`: a string, the XMP packet as XML, from `<x:xmpmeta` to `</x:xmpmeta>`. `null` when the file has none.

## Example

```php
use SergiX44\ImageZen\Image;

$metadata = Image::make('path/to/photo.jpg')->metadata();

$metadata['exif']['Model'] ?? null;         // "Pixel 9"
$metadata['iptc']['AuthorByline'] ?? null;  // "Jane Doe"

if ($metadata['xmp'] !== null) {
    $xmp = simplexml_load_string($metadata['xmp']); // read it with any XML parser
}
```
