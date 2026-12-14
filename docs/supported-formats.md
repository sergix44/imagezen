# Backends and formats

> Choose between the GD, Imagick and libvips backends, switch an image between them, set up libvips, and see which formats each backend reads and writes.

ImageZen runs every method on one of three backends, listed in the `SergiX44\ImageZen\Backend` enum:

| Backend            | Needs                                          | Good for                                                      |
|--------------------|------------------------------------------------|---------------------------------------------------------------|
| `Backend::GD`      | `ext-gd`                                       | The default. Ships with most PHP builds.                      |
| `Backend::IMAGICK` | `ext-imagick` and ImageMagick                  | The widest range of formats.                                  |
| `Backend::VIPS`    | `ext-ffi`, libvips 8.15+ and `jcupitt/vips`    | Speed and low memory use on large images. See [Setting up libvips](#setting-up-libvips). |

Pick the backend when you create the image. Every method works the same on all three.

```php
use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Image;

$image = Image::make('photo.jpg');                    // GD
$image = Image::make('photo.jpg', Backend::IMAGICK);
$image = Image::make('photo.jpg', Backend::VIPS);

$image = Image::canvas(300, 200);                     // GD
$image = Image::canvas(300, 200, backend: Backend::VIPS);
```

When the backend is not installed, `Image::make()` throws a `RuntimeException`. To check first:

```php
if (Backend::VIPS->getDriver()->isAvailable()) {
    // libvips is ready
}
```

## Switching backends

`switchTo()` moves an image to another backend, for example to use a format the first one cannot write:

```php
use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;

Image::make('photo.jpg')       // GD
    ->fit(800, 800)
    ->switchTo(Backend::VIPS)  // GD cannot write HEIC
    ->save('photo.heic', Format::HEIC);
```

- The image moves as a lossless PNG, so nothing is lost but the conversion takes time on large images.
- `switchTo()` discards every [snapshot](https://sergix44.github.io/imagezen/docs/concepts.md#snapshots) of the image.
- `basePath()`, and so `metadata()`, `exif()` and `iptc()`, keep reading the original file. `mime()` reports `image/png` from then
  on.

Methods that combine two images, `insert()`, `distort()`, `mask()` and `fill()` with an image, need both on the same
backend.
Switch the other image first:

```php
$photo = Image::make('photo.jpg', Backend::VIPS);
$watermark = Image::make('watermark.png')->switchTo(Backend::VIPS);

$photo->insert($watermark);
```

## Setting up libvips

The libvips backend talks to the [libvips](https://www.libvips.org) library through
[php-vips](https://github.com/libvips/php-vips), which uses the PHP FFI extension.

1. Install libvips 8.15 or newer:

   ```bash
   # Debian / Ubuntu
   sudo apt-get install --no-install-recommends libvips42t64
   # macOS
   brew install vips
   ```

2. Require php-vips:

   ```bash
   composer require jcupitt/vips
   ```

3. Enable the `ffi` extension and allow it outside the CLI, since php-vips does not support preloading.
   On PHP 8.3 and later php-vips also needs the stack overflow check turned off. In your `php.ini`:

   ```ini
   ffi.enable=true
   zend.max_allowed_stack_size=-1
   ```

`Backend::VIPS` keeps images as 8-bit sRGB with an alpha channel, like the other backends, and it places text the same
way as GD.

## Formats

The output formats are the cases of the `SergiX44\ImageZen\Format` enum:

| Format        | GD | Imagick | libvips |
|---------------|:--:|:-------:|:-------:|
| `Format::PNG` | ✔  |    ✔    |    ✔    |
| `Format::JPG` | ✔  |    ✔    |    ✔    |
| `Format::WEBP`| ✔  |    ✔    |    ✔    |
| `Format::GIF` | ✔  |    ✔    |    ✔    |
| `Format::BMP` | ✔  |    ✔    |   ✔ *   |
| `Format::TIFF`| ❌ |    ✔    |    ✔    |
| `Format::HEIC`| ❌ |    ✔    |   ✔ *   |
| `Format::AVIF`| ✔  |    ✔    |   ✔ *   |

\* libvips saves BMP through its ImageMagick module, and HEIC and AVIF through libheif with an HEVC or AV1 encoder:
they depend on how libvips was built. Your GD, ImageMagick and libheif builds can also leave out formats, such as AVIF
on older GD versions.

When a backend cannot write a format, saving throws a `FormatNotSupportedException`. Reading depends on the same
libraries: each backend decodes the formats its library was built with.

`Format::JPG` is the JPEG format: there is no `Format::JPEG`. Each case has two helpers:

```php
Format::JPG->name(); // "jpg", a file extension
Format::JPG->mime(); // "image/jpeg"
```

See [Loading and saving](https://sergix44.github.io/imagezen/docs/loading-and-saving.md#quality) for what the quality setting does in each format.

## Differences between backends

The backends are built on different libraries, so their output is close but not identical, pixel by pixel. The tests
check each backend against its own reference images. A few getters also behave differently:

- [`filesize()`](https://sergix44.github.io/imagezen/docs/alterations/filesize.md): GD and libvips return the size of the image encoded as PNG now;
  Imagick returns the size of the data the image was loaded from.
- [`mime()`](https://sergix44.github.io/imagezen/docs/alterations/mime.md): GD and libvips keep reporting the format the image was loaded from. With
  Imagick, saving in another format can change it.
