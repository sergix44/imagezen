---
sidebar_position: 2
---

# Supported Formats

ImageZen supports three backends: GD, Imagick and libvips.
Those are listed in the `SergiX44\ImageZen\Backend` enum.

- `Backend::GD`
- `Backend::IMAGICK`
- `Backend::VIPS`

The default backend is `Backend::GD`, but you can change it with the `driver` parameter of the `Image::make()` method,
or the `backend` parameter of the `Image::canvas()` method.

```php
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Backend;

// by default is GD
$image = Image::make('path/to/image.jpg');
$image = Image::canvas(300, 200);

// -> same as
$image = Image::make('path/to/image.jpg', Backend::GD);
$image = Image::canvas(300, 200, backend: Backend::GD);

// for imagick
$image = Image::make('path/to/image.jpg', Backend::IMAGICK);
$image = Image::canvas(300, 200, backend: Backend::IMAGICK);

// for libvips
$image = Image::make('path/to/image.jpg', Backend::VIPS);
$image = Image::canvas(300, 200, backend: Backend::VIPS);
```

## Switching Backends on-the-fly

You can convert an image from one backend to another by using the `switchTo()` method.

```php
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Backend;

$image = Image::make('path/to/image.jpg', Backend::GD);

// switch to imagick
$image->switchTo(Backend::IMAGICK);

// switch to libvips
$image->switchTo(Backend::VIPS);

// switch back to GD
$image->switchTo(Backend::GD);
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

## Supported Formats

All the available formats are listed in the `SergiX44\ImageZen\Format` enum,
here is a list of them, and the supported backends:

| Format         | GD | Imagick | libvips |
|----------------|----|:-------:|:-------:|
| `Format::PNG`  | ✔  |    ✔    |    ✔    |
| `Format::JPEG` | ✔  |    ✔    |    ✔    |
| `Format::WEBP` | ✔  |    ✔    |    ✔    |
| `Format::GIF`  | ✔  |    ✔    |    ✔    |
| `Format::BMP`  | ✔  |    ✔    |   ✔ *   |
| `Format::TIFF` | ❌  |    ✔    |    ✔    |
| `Format::HEIC` | ✔  |    ✔    |   ✔ *   |
| `Format::AVIF` | ✔  |    ✔    |   ✔ *   |

\* libvips saves BMP through its ImageMagick module, and HEIC and AVIF through libheif with an HEVC or AV1 encoder: they
depend on how libvips was built. When a format is missing, saving throws a `FormatNotSupportedException`.

Imagick supports more formats than GD, but it's not available by default in most PHP installations.
It's also marginally faster than GD, but it's not noticeable in most cases.
