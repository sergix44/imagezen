# `greyscale()`

> Convert the image to greyscale. The alpha channel is kept.

# `greyscale()`

```php
->greyscale(): SergiX44\ImageZen\Image
```

## Parameters

_This method has no parameters._

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->greyscale();

```
