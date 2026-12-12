# `make()`

> Initialize a new Image instance from a file path, a URL, a data URI, image bytes or a native image object.

# `make()`

```php
Image::make(GdImage|Imagick|Jcupitt\Vips\Image|string $image, [SergiX44\ImageZen\Backend $driver = SergiX44\ImageZen\Backend::GD]): SergiX44\ImageZen\Image
```

For a native object the backend is picked from its class. See [Loading and saving](https://sergix44.github.io/imagezen/docs/loading-and-saving.md#loading-an-image).

## Parameters

- `GdImage|Imagick|Jcupitt\Vips\Image|string $image`: A file path, a URL, a data URI, image bytes, or a native image.
- `SergiX44\ImageZen\Backend $driver`: The backend to use, default is GD.

## Returns

Instance of `SergiX44\ImageZen\Image`.

## Example

```php
use SergiX44\ImageZen\Image;

// with default driver
$image = Image::make('path/to/image.jpg');

// with Imagick driver
$image = Image::make('path/to/image.jpg', \SergiX44\ImageZen\Backend::IMAGICK);

// with libvips driver
$image = Image::make('path/to/image.jpg', \SergiX44\ImageZen\Backend::VIPS);

// from a URL
$image = Image::make('https://example.com/image.jpg');

// from a data URI
$image = Image::make('data:image/png;base64,iVBORw0KGgo...');

// from image bytes you already have in memory, such as an upload
$image = Image::make(file_get_contents('path/to/image.jpg'));

// from a native image: GdImage, Imagick or Jcupitt\Vips\Image
$image = Image::make(imagecreatefromjpeg('path/to/image.jpg'));
```
