<p align="center">
  <img src="https://i.imgur.com/k6NyH89.jpg" width="400px">
</p>

> Yet another image manipulation library for PHP

[![Latest Version on Packagist](https://img.shields.io/packagist/v/sergix44/imagezen.svg?style=flat-square)](https://packagist.org/packages/sergix44/imagezen)
[![Tests](https://img.shields.io/github/actions/workflow/status/sergix44/imagezen/run-tests.yml?branch=master&label=tests&style=flat-square)](https://github.com/sergix44/imagezen/actions/workflows/run-tests.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/sergix44/imagezen.svg?style=flat-square)](https://packagist.org/packages/sergix44/imagezen)

ImageZen is a PHP library to load, change and save images, with one fluent, typed API on top of GD, Imagick or
libvips. It's extensible: you can add your own operations and call them like the built-in ones.
The core operations are based on [Intervention Image](https://github.com/intervention/image).

## Installation

You can install the package via composer:

```bash
composer require sergix44/imagezen
```

Requires PHP 8.3 or later and at least one backend: `ext-gd` (the default), `ext-imagick`, or libvips with `ext-ffi`
and `jcupitt/vips`.

## Usage

```php
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;

Image::make('photos/beach.jpg')       // GD by default, or Image::make($path, Backend::VIPS)
    ->orientate()
    ->fit(1200, 630)
    ->sharpen(10)
    ->save('public/beach.webp', Format::WEBP, 80);
```

See the [documentation](https://sergix44.github.io/imagezen/) for every method.

For AI coding agents, the docs are also published as [llms.txt](https://sergix44.github.io/imagezen/llms.txt) and
[llms-full.txt](https://sergix44.github.io/imagezen/llms-full.txt).

## Testing

```bash
composer test
```

## Changelog

Please see the [releases](https://github.com/sergix44/imagezen/releases) for what has changed recently.

## Contributing

Please see [CONTRIBUTING](https://github.com/spatie/.github/blob/main/CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Sergio Brighenti](https://github.com/SergiX44)
- [All Contributors](../../contributors)

## License

The AGPL-3.0 License. Please see [License File](LICENSE.md) for more information.
