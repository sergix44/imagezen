# `destroy()`

> Clear the image from memory, after this the image is no longer usable.

# `destroy()`

```php
->destroy(): void
```

## Parameters

_This method has no parameters._

## Returns

`void`, no return value.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/image.jpg')
    ->destroy();
// $image is no longer usable

```
