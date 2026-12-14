# Errors

> The exceptions ImageZen throws, when each one happens and how to fix it.

ImageZen's own exceptions are in the `SergiX44\ImageZen\Exceptions` namespace and extend PHP's `Exception`. Invalid
arguments throw PHP's `InvalidArgumentException`, and a missing backend or PHP extension throws a `RuntimeException`.

| Exception                            | Thrown when                                                  | Fix                                                       |
|--------------------------------------|--------------------------------------------------------------|-----------------------------------------------------------|
| `CannotLoadImageException`           | `Image::make()` cannot decode the source: a missing file, corrupt data or a format the backend cannot read. | Check the path, or try another backend. |
| `FormatNotSupportedException`        | The backend cannot write the format passed to `save()`, `stream()`, `base64()` or `response()`. | Pick a format from the [formats table](https://sergix44.github.io/imagezen/docs/supported-formats.md#formats), or `switchTo()` a backend that writes it. |
| `AlterationNotImplementedException`  | A method has no implementation for the current backend. This only happens with [your own alterations](https://sergix44.github.io/imagezen/docs/extend.md#alterations). | Implement the backend's interface, or `switchTo()` a backend the alteration supports. |
| `AlterationAlreadyRegistered`        | `register()` gets an alteration whose `$id` is already registered on the image, including the built-in ids. | Pick another `$id`.                       |
| `InvalidAlterationException`         | `register()` gets a class that does not extend `SergiX44\ImageZen\Alteration`. | Extend `Alteration`.                       |
| `RuntimeException`                   | The backend is not installed. Also thrown by `metadata()`, `exif()` and `iptc()` when PHP lacks the `exif` extension or the `iptcparse()` function. | Install the extension. For libvips, see [Setting up libvips](https://sergix44.github.io/imagezen/docs/supported-formats.md#setting-up-libvips). |
| `InvalidArgumentException`           | An argument is out of range, `Color::from()` cannot read a string, a snapshot does not exist, a method name is unknown, or `fill()` gets an image on another backend. | Read the message: it names the problem. |

## Argument ranges

These methods check their arguments and throw an `InvalidArgumentException` outside these ranges:

| Method                                                   | Range               |
|----------------------------------------------------------|---------------------|
| [`blur($amount)`](https://sergix44.github.io/imagezen/docs/alterations/blur.md), [`heavyBlur($amount)`](https://sergix44.github.io/imagezen/docs/alterations/heavyBlur.md) | 1 to 100 |
| [`brightness($level)`](https://sergix44.github.io/imagezen/docs/alterations/brightness.md), [`contrast($level)`](https://sergix44.github.io/imagezen/docs/alterations/contrast.md) | -100 to 100 |
| [`colorize($red, $green, $blue)`](https://sergix44.github.io/imagezen/docs/alterations/colorize.md) | -100 to 100 each |
| [`distort($image, ...$corners)`](https://sergix44.github.io/imagezen/docs/alterations/distort.md) | Corners forming a convex shape, clockwise from the top-left |
| [`opacity($transparency)`](https://sergix44.github.io/imagezen/docs/alterations/opacity.md)    | 0 to 100            |
| [`polygon($points)`](https://sergix44.github.io/imagezen/docs/alterations/polygon.md)          | At least 3 points, integer coordinates |

## Combining images from different backends

`insert()`, `distort()`, `mask()` and `fill()` with an image need both images on the same backend. `fill()` checks it
and throws an `InvalidArgumentException`; the others fail with a PHP error. Call [`switchTo()`](https://sergix44.github.io/imagezen/docs/alterations/switchTo.md) on one
of them first.
