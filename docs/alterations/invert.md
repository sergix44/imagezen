# `invert()`

> Invert the colors of the image, like a photographic negative. The alpha channel is kept.

# `invert()`

```php
->invert(): SergiX44\ImageZen\Image
```

## Parameters

_This method has no parameters._

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->invert();

```
