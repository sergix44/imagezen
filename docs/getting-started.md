# Getting started

> Install ImageZen, load an image, change it with chained method calls and save the result.

ImageZen is a PHP library to load, change and save images. You call the same methods whichever image backend does the
work: GD, Imagick or libvips.

It started as a fork of [Intervention Image](https://github.com/intervention/image) and keeps most of its method names, with
a typed API built on enums, named arguments and a `Color` object.

- **Three backends**: GD, Imagick and libvips behind one API. You can [switch](https://sergix44.github.io/imagezen/docs/supported-formats.md#switching-backends) an
  image from one to another at any point.
- **Extensible**: add your own [methods and filters](https://sergix44.github.io/imagezen/docs/extend.md) and call them like the built-in ones.
- **Typed**: enums for formats, positions and backends instead of magic strings.
- **Tested**: the output of every method is compared with reference images on each backend.

## Requirements

- PHP 8.3 or later, with the `fileinfo` extension.
- At least one backend:
  - `ext-gd` for GD, the default. Most PHP builds include it.
  - `ext-imagick` for Imagick.
  - `ext-ffi`, the libvips library and the `jcupitt/vips` package for libvips. See
    [Setting up libvips](https://sergix44.github.io/imagezen/docs/supported-formats.md#setting-up-libvips).

## Installation

```bash
composer require sergix44/imagezen
```

## Your first image

```php
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;

Image::make('photos/beach.jpg')   // load a file, a URL or a data URI
    ->orientate()                 // turn it upright, as the camera's Exif data says
    ->fit(1200, 630)              // resize and crop to exactly 1200x630
    ->sharpen(10)
    ->save('public/beach.webp', Format::WEBP, 80);
```

`Image::make()` loads an image with GD. Pass a backend to use another one:

```php
use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Image;

$image = Image::make('photos/beach.jpg', Backend::VIPS);
```

To start from an empty image instead, use `Image::canvas()`:

```php
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Image;

$image = Image::canvas(800, 400, Color::white());
```

## Methods and getters

Methods that change the image return the same `Image` instance, so you can chain them. The image is changed in
place: `$image->blur(10)` changes `$image` itself.

Getters return a value instead, so they end a chain:

```php
$image = Image::make('photos/beach.jpg');

$image->width();       // 4032
$image->height();      // 3024
$image->mime();        // "image/jpeg"
$image->exif('Model'); // "Pixel 9"
```

To keep the original while you change a copy, clone the image, or take a [snapshot](https://sergix44.github.io/imagezen/docs/concepts.md#snapshots):

```php
$thumbnail = (clone $image)->fit(200, 200);
```

## Where to go next

- [Core concepts](https://sergix44.github.io/imagezen/docs/concepts.md): coordinates, positions, constraints and snapshots.
- [Loading and saving](https://sergix44.github.io/imagezen/docs/loading-and-saving.md): every input source and output format.
- [Colors](https://sergix44.github.io/imagezen/docs/colors.md) and [Drawing text and shapes](https://sergix44.github.io/imagezen/docs/drawing.md).
- [Methods](/docs/category/available-methods): the reference of every method, grouped by what it does.

## Docs for AI agents

These docs are also published for coding agents, following the [llms.txt](https://llmstxt.org) convention:

- [`llms.txt`](pathname:///llms.txt): an index of every page, with a short summary of each.
- [`llms-full.txt`](pathname:///llms-full.txt): the whole documentation in one Markdown file.
- Every page as Markdown: add `.md` to its URL, for example
  [`/docs/getting-started.md`](pathname:///docs/getting-started.md).
