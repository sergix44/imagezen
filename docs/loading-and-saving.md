# Loading and saving

> Every source Image::make() accepts, blank canvases, and how to save, stream or send an image, with the quality setting of each format.

## Loading an image

`Image::make()` accepts:

| Source                    | Example                                              |
|---------------------------|------------------------------------------------------|
| A local file path         | `Image::make('photos/beach.jpg')`                    |
| A URL                     | `Image::make('https://example.com/beach.jpg')`       |
| A data URI                | `Image::make('data:image/png;base64,iVBORw0KGgo...')` |
| Image bytes               | `Image::make($request->getContent())`, `Image::make(file_get_contents($path))` |
| A native image object     | `Image::make($gdImage)`, `Image::make($imagick)`, `Image::make($vipsImage)` |

The second argument picks the [backend](https://sergix44.github.io/imagezen/docs/supported-formats.md), GD by default. For a native object the backend is
picked from its class and the argument is ignored.

```php
use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Image;

$image = Image::make('photos/beach.jpg', Backend::IMAGICK);
```

- A URL is read with `file_get_contents()`, so it needs `allow_url_fopen` enabled. To control timeouts or headers,
  download the image yourself and pass its bytes to `make()`.
- When the source cannot be decoded, `make()` throws a `CannotLoadImageException`.
- When the backend is not installed, it throws a `RuntimeException`.
- Only images loaded from a local file remember where they came from: [`basePath()`](https://sergix44.github.io/imagezen/docs/alterations/basePath.md)
  returns that path, and [`metadata()`](https://sergix44.github.io/imagezen/docs/alterations/metadata.md), [`exif()`](https://sergix44.github.io/imagezen/docs/alterations/exif.md) and
  [`iptc()`](https://sergix44.github.io/imagezen/docs/alterations/iptc.md) read the metadata from that file.

## Creating a blank image

`Image::canvas()` creates an image of the given size, transparent unless you pass a color:

```php
use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Image;

$image = Image::canvas(1200, 630);                                        // transparent, GD
$image = Image::canvas(1200, 630, Color::from('#1d2333'));                // filled
$image = Image::canvas(1200, 630, Color::white(), Backend::VIPS);         // filled, libvips
```

## Saving and output

ImageZen never picks the format from the file extension: every output method takes a `SergiX44\ImageZen\Format`,
PNG by default. `$image->save('photo.jpg')` writes PNG data into `photo.jpg`.

| Method                                         | Returns                                                     |
|------------------------------------------------|-------------------------------------------------------------|
| [`save($path, $format, $quality)`](https://sergix44.github.io/imagezen/docs/alterations/save.md) | `bool`, after writing the file                   |
| [`stream($format, $quality)`](https://sergix44.github.io/imagezen/docs/alterations/stream.md)    | A PSR-7 `StreamInterface` with the encoded image |
| [`base64($format, $quality)`](https://sergix44.github.io/imagezen/docs/alterations/base64.md)    | A data URI: `data:image/jpeg;base64,...`         |
| [`response($format, $quality)`](https://sergix44.github.io/imagezen/docs/alterations/response.md) | A PSR-7 `ResponseInterface`, status 200, with `Content-Type` set |

```php
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;

$image = Image::make('photos/beach.jpg')->widen(1200);

$image->save('public/beach.avif', Format::AVIF, 60);

$bytes = (string) $image->stream(Format::WEBP, 80);     // the encoded image as a string
$html = '<img src="'.$image->base64(Format::JPG).'">';  // an inline image
return $image->response(Format::WEBP);                  // from a PSR-7 controller
```

You can save the same image several times, in different formats, and keep changing it in between.

### Quality

`$quality` goes from 0 to 100 and defaults to 90. What it does depends on the format:

| Format                                   | Effect of `$quality`                                               |
|------------------------------------------|--------------------------------------------------------------------|
| `JPG`, `WEBP`, `AVIF`, `HEIC`, `TIFF`    | Lossy quality: lower is smaller and blurrier.                      |
| `PNG`                                    | PNG is lossless. GD maps the value to a zlib level from 0 to 9, so a higher value compresses harder. Imagick and libvips ignore it. |
| `GIF`, `BMP`                             | Ignored.                                                           |

### Transparency

PNG, WebP, AVIF, HEIC and TIFF keep the alpha channel, and GIF keeps fully transparent pixels. JPEG has no
transparency: Imagick and libvips put transparent areas
on white, while GD drops the alpha channel and transparent pixels show the color they hold, often black. To choose the
background yourself, place the image on a canvas first:

```php
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;

$logo = Image::make('logo.png');

Image::canvas($logo->width(), $logo->height(), Color::white())
    ->insert($logo)
    ->save('logo.jpg', Format::JPG);
```

### Metadata

Imagick and libvips save the image with the metadata of the file it was loaded from: its Exif, IPTC and XMP data,
comments and color profile. GD drops all of it when it loads an image. To save without metadata on every backend, call
[`stripMetadata()`](https://sergix44.github.io/imagezen/docs/alterations/stripMetadata.md):

```php
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;

Image::make('photos/beach.jpg')
    ->orientate()     // the Exif orientation goes with the metadata
    ->stripMetadata()
    ->save('public/beach.jpg', Format::JPG);
```

To read the metadata instead, see [`metadata()`](https://sergix44.github.io/imagezen/docs/alterations/metadata.md).

## Format of the source

[`mime()`](https://sergix44.github.io/imagezen/docs/alterations/mime.md) returns the MIME type of the data the image was loaded from, such as
`image/jpeg`, or `image/png` for a canvas. Read it before saving: with Imagick, saving in another format can change
it.
