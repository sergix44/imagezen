---
title: Extending
description: Add your own methods to ImageZen with alterations, one implementation per backend, and bundle method calls into reusable filters.
---

# Extending

There are two ways to add your own operations:

- A **filter** bundles calls to existing methods, such as a watermark preset. It works on every backend.
- An **alteration** is a new method, written against the native API of each backend you want to support.

## Filters

A filter implements `SergiX44\ImageZen\Filter`. Its `apply()` method receives the image:

```php
use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Filter;
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;

class Watermark implements Filter
{
    public function __construct(private string $logoPath)
    {
    }

    public function apply(Image $image): mixed
    {
        // load the logo with the backend of the image, so insert() can combine them
        $logo = Image::make($this->logoPath, Backend::fromObject($image->getCore()))
            ->widen(intdiv($image->width(), 5))
            ->opacity(60);

        return $image->insert($logo, Position::BOTTOM_RIGHT, 24, 24);
    }
}

Image::make('photo.jpg')
    ->filter(new Watermark('logo.png'))
    ->save('photo-watermarked.jpg', Format::JPG);
```

`filter()` returns what `apply()` returns, or the image when `apply()` returns `null`. Return the image to keep the
chain going.

## Alterations

An alteration extends `SergiX44\ImageZen\Alteration`, sets a unique `$id`, and implements one interface for each
backend it supports:

| Backend | Interface                                              | Method                                   |
|---------|--------------------------------------------------------|------------------------------------------|
| GD      | `SergiX44\ImageZen\Drivers\Gd\GdAlteration`            | `applyWithGd(Image $image): mixed`       |
| Imagick | `SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration`  | `applyWithImagick(Image $image): mixed`  |
| libvips | `SergiX44\ImageZen\Drivers\Vips\VipsAlteration`        | `applyWithVips(Image $image): mixed`     |

Calling the method on a backend whose interface is missing throws an `AlterationNotImplementedException`.

```php
use Jcupitt\Vips\BandFormat;
use SergiX44\ImageZen\Alteration;
use SergiX44\ImageZen\Drivers\Gd\GdAlteration;
use SergiX44\ImageZen\Drivers\Imagick\ImagickAlteration;
use SergiX44\ImageZen\Drivers\Vips\VipsAlteration;
use SergiX44\ImageZen\Image;

class Negative extends Alteration implements GdAlteration, ImagickAlteration, VipsAlteration
{
    public static string $id = 'negative';

    public function __construct(private bool $keepAlpha = true)
    {
    }

    public function applyWithGd(Image $image): null
    {
        // GdImage, Imagick and libvips images are reached with getCore()
        imagefilter($image->getCore(), IMG_FILTER_NEGATE);

        return null;
    }

    public function applyWithImagick(Image $image): null
    {
        $image->getCore()->negateImage(false, \Imagick::CHANNEL_ALL - \Imagick::CHANNEL_ALPHA);

        return null;
    }

    public function applyWithVips(Image $image): null
    {
        // libvips images are immutable: build a new one and swap it in with replaceCore()
        $core = $image->getCore();
        $inverted = $core->extract_band(0, ['n' => 3])->invert()->bandjoin($core->extract_band(3));
        $this->replaceCore($image, $inverted->cast(BandFormat::UCHAR));

        return null;
    }
}
```

- The constructor receives the arguments of the method call: `$image->negative(false)` runs
  `new Negative(false)`.
- Return `null` to make the method return the image, so it can be chained. Return anything else to make it a getter:
  `$image->dominantColor()` could return a `Color`.
- When an operation creates a new native image instead of changing the current one, as GD's `imagecrop()` does or as
  every libvips operation does, pass the new image to `$this->replaceCore($image, $new)`.
- libvips images in ImageZen always have four 8-bit bands: red, green, blue and alpha. Return the same layout.

### Registering an alteration

Alterations are registered on each image, with `register()`. Then call them like built-in methods, or through
`alterate()`:

```php
$image = Image::make('photo.jpg')->register(Negative::class);

$image->negative();
$image->alterate('negative', false); // the same, by id
```

- `register()` accepts several classes at once: `->register(Negative::class, Sepia::class)`.
- Registration lasts for that image only. Images you create later need their own `register()` call, so wrap
  `Image::make()` in a factory of your own if you use custom alterations everywhere.
- An id can be registered once per image, and built-in ids such as `blur` are taken: registering a taken id throws an
  `AlterationAlreadyRegistered` exception.
- A class that does not extend `Alteration` throws an `InvalidAlterationException`.

Your IDE does not know about methods called through the magic `__call()`. To get autocompletion, call `alterate()`, or
declare the methods with `@method` tags in a subclass or a stub file.
