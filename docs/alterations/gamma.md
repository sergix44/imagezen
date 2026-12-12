# `gamma()`

> Apply a gamma correction to the image.

# `gamma()`

```php
->gamma(float $correction): SergiX44\ImageZen\Image
```

## Parameters

- `float $correction`: The amount of gamma correction (0.1-9.99)

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->gamma(1.2); // apply a gamma correction of 1.2

```
