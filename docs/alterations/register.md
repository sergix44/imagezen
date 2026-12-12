# `register()`

> Register one or more custom alterations on this image, so they can be called as methods.

# `register()`

```php
->register(string ...$classes): SergiX44\ImageZen\Image
```

Registration lasts for this image only. See [Alterations](https://sergix44.github.io/imagezen/docs/extend.md#alterations).

## Parameters

- `string $classes`: A class or a list of classes extending the Alteration base class.

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->register(MyGrayscale::class, MyBlur::class);

```
