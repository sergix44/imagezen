<?php

use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Draws\Color;
use SergiX44\ImageZen\Draws\Flip;
use SergiX44\ImageZen\Draws\Position;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Draws\Text;
use SergiX44\ImageZen\Draws\TrimFrom;
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;
use SergiX44\ImageZen\Shapes\Circle;
use SergiX44\ImageZen\Shapes\Ellipse;
use SergiX44\ImageZen\Shapes\Point;

it('can create an empty canvas', function ($driver) {
    [$out, $expected] = prepare($this, 'empty_canvas', $driver);

    Image::canvas(100, 100, backend: $driver)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected, 100);

    unlink($out);
})->with('drivers');

it('can create an empty canvas with a color', function ($driver) {
    [$out, $expected] = prepare($this, 'colored_canvas', $driver);

    Image::canvas(100, 100, Color::fuchsia(), $driver)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected, 100);

    unlink($out);
})->with('drivers');

it('can blur an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_blur', $driver);

    Image::make($file, $driver)
        ->blur()
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);

    unlink($out);
})->with('drivers', 'baboon');

it('can heavy blur an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_heavy_blur', $driver);

    Image::make($file, $driver)
        ->heavyBlur()
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);

    unlink($out);
})->with('drivers', 'baboon');

it('can blur an image with a custom amount', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_blur_50', $driver);
    Image::make($file, $driver)
        ->blur(5)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);

    unlink($out);
})->with('drivers', 'baboon');

it('can heavy blur an image with a custom amount', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_heavy_blur_11', $driver);
    Image::make($file, $driver)
        ->heavyBlur(11)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);

    unlink($out);
})->with('drivers', 'baboon');

it('can change brightness of an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_brightness_50', $driver);
    Image::make($file, $driver)
        ->brightness(50)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);

    unlink($out);
})->with('drivers', 'baboon');

it('can draw an ellipse', function ($driver) {
    [$out, $expected] = prepare($this, 'ellipse_on_canvas', $driver);

    Image::canvas(100, 100, backend: $driver)
        ->ellipse(55, 20, 50, 50, function (Ellipse $draw) {
            $draw->background(Color::fuchsia())
                ->border(2, Color::green());
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);

    unlink($out);
})->with('drivers');

it('can draw a circle', function ($driver) {
    [$out, $expected] = prepare($this, 'circle_on_canvas', $driver);

    Image::canvas(100, 100, backend: $driver)
        ->circle(50, 50, 50, function (Circle $draw) {
            $draw->background(Color::black())
                ->border(2, Color::gold());
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);

    unlink($out);
})->with('drivers');

it('can draw a circle on a image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'circle_on_image', $driver);

    Image::make($file, $driver)
        ->circle(50, 50, 50, function (Circle $draw) {
            $draw->background(Color::teal())
                ->border(2, Color::black());
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);

    unlink($out);
})->with('drivers', 'baboon');

it('can colorize an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_colorize', $driver);

    Image::make($file, $driver)
        ->colorize(0, 0, 20)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);

    unlink($out);
})->with('drivers', 'baboon');

it('rejects colorize levels out of range', function ($driver, $file) {
    prepare($this, '_', $driver);

    $image = Image::make($file, $driver);

    expect(fn () => $image->colorize(0, 0, 101))
        ->toThrow(InvalidArgumentException::class, 'Blue must be between -100 and 100');
})->with('drivers', 'tile');

it('can change image contrast', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_contrast_50', $driver);

    Image::make($file, $driver)
        ->contrast(50)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can crop an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_crop', $driver);

    Image::make($file, $driver)
        ->crop(100, 100)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can distort an image on top of another', function ($driver, $file, $file2) {
    [$out, $expected] = prepare($this, 'fruit_with_baboon_distorted', $driver);

    Image::make($file, $driver)
        ->distort(Image::make($file2, $driver), new Point(180, 90), new Point(470, 60), new Point(500, 400), new Point(150, 380))
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit', 'baboon');

it('can distort an image on a transparent canvas', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_distorted', $driver);

    Image::canvas(200, 200, backend: $driver)
        ->distort(Image::make($file, $driver), new Point(30, 10), new Point(190, 40), new Point(170, 190), new Point(10, 150))
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('distorts only inside the corners, clipped to the image', function ($driver) {
    prepare($this, '_', $driver);

    $red = Image::canvas(10, 10, Color::rgb(255, 0, 0), $driver);

    $inside = Image::canvas(100, 100, Color::white(), $driver)
        ->distort($red, new Point(20, 20), new Point(80, 30), new Point(70, 80), new Point(30, 70));

    expect($inside->pickColor(50, 50)->toHex())->toBe('#ff0000')
        ->and($inside->pickColor(5, 5)->toHex())->toBe('#ffffff')
        ->and($inside->pickColor(90, 50)->toHex())->toBe('#ffffff')
        ->and($inside->pickColor(50, 95)->toHex())->toBe('#ffffff');

    $covering = Image::canvas(50, 50, Color::white(), $driver)
        ->distort($red, new Point(-10, -10), new Point(60, -10), new Point(60, 60), new Point(-10, 60));

    expect($covering->pickColor(0, 0)->toHex())->toBe('#ff0000')
        ->and($covering->pickColor(49, 49)->toHex())->toBe('#ff0000');

    $outside = Image::canvas(50, 50, Color::white(), $driver)
        ->distort($red, new Point(60, 60), new Point(90, 60), new Point(90, 90), new Point(60, 90));

    expect($outside->pickColor(49, 49)->toHex())->toBe('#ffffff');

    // the horizon of this perspective crosses the centre of pixel (12, 11), just outside the right edge
    $horizon = Image::canvas(20, 20, Color::white(), $driver)
        ->distort($red, new Point(0, 8), new Point(14, 8), new Point(12, 12), new Point(9, 17));

    // at most a light antialiased edge, not a pixel of the source
    expect($horizon->pickColor(12, 11)->green)->toBeGreaterThan(150);
})->with('drivers');

it('rejects distort corners that do not form a convex shape', function ($driver, $file) {
    prepare($this, '_', $driver);

    $image = Image::make($file, $driver);
    $source = Image::make($file, $driver);

    // bottom corners swapped: the edges cross
    expect(fn () => $image->distort($source, new Point(0, 0), new Point(10, 0), new Point(0, 10), new Point(10, 10)))
        ->toThrow(InvalidArgumentException::class, 'The corners must form a convex shape')
        // three corners in a line
        ->and(fn () => $image->distort($source, new Point(0, 0), new Point(5, 0), new Point(10, 0), new Point(0, 10)))
        ->toThrow(InvalidArgumentException::class, 'The corners must form a convex shape');
})->with('drivers', 'tile');

it('can fill a canvas with a color', function ($driver) {
    [$out, $expected] = prepare($this, 'canvas_color_fill', $driver);

    Image::canvas(100, 100, backend: $driver)
        ->fill(Color::red())
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers');

it('can fill a canvas with a image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'canvas_image_fill', $driver);

    Image::canvas(800, 800, backend: $driver)
        ->fill(Image::make($file, $driver))
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can fill an image with a color', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'image_color_fill', $driver);

    Image::make($file, $driver)
        ->fill(Color::teal(), 9, 9)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'tile');

it('can fit an image into another', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_fit', $driver);

    Image::make($file, $driver)
        ->fit(500, 1000, position: Position::BOTTOM_RIGHT)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can flip an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_flip', $driver);

    Image::make($file, $driver)
        ->flip(Flip::VERTICAL)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can change the gamma of an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_gamma_02', $driver);

    Image::make($file, $driver)
        ->gamma(0.2)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can change an image to greyscale', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_greyscale', $driver);

    Image::make($file, $driver)
        ->greyscale()
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can heighten an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_heighten', $driver);

    Image::make($file, $driver)
        ->heighten(200)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('can widen an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_widen', $driver);

    Image::make($file, $driver)
        ->widen(200)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('can insert an image on top of another', function ($driver, $file, $file2) {
    [$out, $expected] = prepare($this, 'fruit_with_baboon', $driver);

    Image::make($file, $driver)
        ->insert(Image::make($file2, $driver))
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit', 'baboon');

it('can interlace an image', function ($driver, $file) {
    [$out,] = prepare($this, 'fruit_interlace', $driver);

    Image::make($file, $driver)
        ->interlace()
        ->save($out, quality: 100);


    $handle = fopen($out, 'rb');
    $contents = fread($handle, 32);
    fclose($handle);
    $isInterlaced = ord($contents[28]) !== 0;

    expect($out)
        ->toBeFile()
        ->and($isInterlaced)->toBeTrue();

    unlink($out);
})->with('drivers', 'fruit');

it('can invert an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_inverted', $driver);

    Image::make($file, $driver)
        ->invert()
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can limit colors of an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_color_limited', $driver);

    Image::make($file, $driver)
        ->limitColors(4)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon')->skipOnWindows()->skipOnMac();

it('can draw a line on an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_with_line', $driver);

    Image::make($file, $driver)
        ->line(10, 10, 100, 100, function ($draw) {
            $draw->color(Color::fuchsia());
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can change a pixel an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'tile_with_pixel', $driver);

    Image::make($file, $driver)
        ->pixel(Color::fuchsia(), 10, 10)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'tile');

it('can mask an image with of another', function ($driver, $file, $file2) {
    [$out, $expected] = prepare($this, 'fruit_with_baboon_mask', $driver);

    Image::make($file, $driver)
        ->mask(Image::make($file2, $driver), false)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon', 'fruit')->skipOnWindows()->skipOnMac();

it('can get the mime of an image', function ($driver, $file) {
    prepare($this, '_', $driver);
    $mime = Image::make($file, $driver)->mime();
    expect($mime)->toBe('image/png');
})->with('drivers', 'baboon');

it('reports png as the mime of a canvas', function ($driver) {
    prepare($this, '_', $driver);
    expect(Image::canvas(10, 10, backend: $driver)->mime())->toBe('image/png');
})->with('drivers');

it('can change the opacity an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_opacity_70', $driver);

    Image::make($file, $driver)
        ->opacity(70)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can get the exif of an image', function ($driver, $file) {
    $exif = Image::make($file, $driver)->exif();

    expect($exif)->toBeArray();
    expect($exif['FileName'])->toBe('exif.jpg');
    expect($exif['FileSize'])->toBe(7791);
    expect($exif['FileType'])->toBe(2);
})->with('drivers', 'exif');

it('returns null for a missing exif key', function ($driver, $file) {
    prepare($this, '_', $driver);

    expect(Image::make($file, $driver)->exif('NotAnExifKey'))->toBeNull();
})->with('drivers', 'exif');

it('returns no exif data for an image without it', function ($driver, $file) {
    prepare($this, '_', $driver);

    $image = Image::make($file, $driver);

    expect($image->exif())->toBe([])
        ->and($image->exif('Model'))->toBeNull();
})->with('drivers', 'tile');

it('can get the iptc of an image', function ($driver, $file) {
    prepare($this, '_', $driver);

    $image = Image::make($file, $driver);

    expect($image->iptc())->toBeArray()->toHaveKey('Caption')
        ->and($image->iptc('AuthorByline'))->toBe('Oliver Vogel')
        ->and($image->iptc('Caption'))->toBeNull()
        ->and($image->iptc('NotAnIptcKey'))->toBeNull();
})->with('drivers', 'exif');

it('returns no iptc data for an image not loaded from a file', function ($driver, $file) {
    prepare($this, '_', $driver);

    $image = Image::make(file_get_contents($file), $driver);

    expect($image->iptc())->toBe([])
        ->and($image->iptc('AuthorByline'))->toBeNull();
})->with('drivers', 'exif');

it('can get all the metadata of an image', function ($driver, $file) {
    prepare($this, '_', $driver);

    $metadata = Image::make($file, $driver)->metadata();

    expect($metadata)->toHaveKeys(['exif', 'iptc', 'xmp'])
        ->and($metadata['exif']['Artist'])->toBe('Oliver Vogel')
        ->and($metadata['iptc']['AuthorByline'])->toBe('Oliver Vogel')
        ->and($metadata['xmp'])
        ->toStartWith('<x:xmpmeta ')
        ->toEndWith('</x:xmpmeta>')
        ->toContain('xmp:CreatorTool="Adobe Photoshop CS6 (Macintosh)"');
})->with('drivers', 'exif');

it('returns no metadata for an image without it', function ($driver, $file) {
    prepare($this, '_', $driver);

    expect(Image::make($file, $driver)->metadata())->toBe(['exif' => [], 'iptc' => [], 'xmp' => null]);
})->with('drivers', 'tile');

it('returns no metadata for an image not loaded from a file', function ($driver, $file) {
    prepare($this, '_', $driver);

    $image = Image::make(file_get_contents($file), $driver);

    expect($image->metadata())->toBe(['exif' => [], 'iptc' => [], 'xmp' => null]);
})->with('drivers', 'exif');

it('can save an image without its metadata', function ($driver, $file) {
    [$out] = prepare($this, 'exif_stripped', $driver, 'jpg');

    Image::make($file, $driver)
        ->stripMetadata()
        ->save($out, Format::JPG);

    $metadata = Image::make($out, $driver)->metadata();

    // PHP still reports the file itself (FileName, FileSize...) for a JPEG without Exif data
    expect($metadata['exif']['SectionsFound'] ?? '')->not->toContain('IFD0')->not->toContain('EXIF')
        ->and($metadata['exif'])->not->toHaveKey('Artist')
        ->and($metadata['iptc'])->toBe([])
        ->and($metadata['xmp'])->toBeNull();
    unlink($out);
})->with('drivers', 'exif');

it('keeps the metadata when saving without stripping it', function ($driver, $file) {
    [$out] = prepare($this, 'exif_kept', $driver, 'jpg');

    Image::make($file, $driver)->save($out, Format::JPG);

    $metadata = Image::make($out, $driver)->metadata();

    expect($metadata['exif']['Artist'])->toBe('Oliver Vogel')
        ->and($metadata['iptc']['AuthorByline'])->toBe('Oliver Vogel')
        ->and($metadata['xmp'])->toContain('xmp:CreatorTool="Adobe Photoshop CS6 (Macintosh)"');
    unlink($out);
})->with([[Backend::IMAGICK], [Backend::VIPS]], 'exif');

it('still reads the original metadata after stripping it', function ($driver, $file) {
    prepare($this, '_', $driver);

    // stored as 60x30 with an Exif orientation of 6
    $image = Image::make($file, $driver)->stripMetadata();

    expect($image->exif('Orientation'))->toBe('6');

    $image->orientate();

    expect($image->width())->toBe(30)
        ->and($image->height())->toBe(60);
})->with('drivers', 'orientation');

it('leaves an upright image unchanged when orientating', function ($driver, $file) {
    prepare($this, '_', $driver);

    // exif.jpg has an Exif orientation of 1: already upright
    $image = Image::make($file, $driver);
    $size = [$image->width(), $image->height()];

    $image->orientate();

    expect([$image->width(), $image->height()])->toBe($size);
})->with('drivers', 'exif');

it('can orientate an image', function ($driver, $file) {
    prepare($this, '_', $driver);

    // stored as 60x30, red on the left and blue on the right, with an Exif orientation of 6
    $image = Image::make($file, $driver)->orientate();

    expect($image->width())->toBe(30)
        ->and($image->height())->toBe(60)
        ->and($image->pickColor(15, 5)->red)->toBeGreaterThan(200)
        ->and($image->pickColor(15, 55)->blue)->toBeGreaterThan(200);
})->with('drivers', 'orientation');

it('can pixelate an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_pixeled', $driver);

    Image::make($file, $driver)
        ->pixelate(10)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected, 95);
    unlink($out);
})->with('drivers', 'baboon');

it('can draw a polygon on an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_polygon', $driver);

    Image::make($file, $driver)
        ->polygon([
            10,
            10,
            100,
            100,
            10,
            100,
        ], function ($draw) {
            $draw->background(Color::fuchsia());
            $draw->border(0);
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can draw a polygon on an image with no arguments', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_polygon_no_arguments', $driver);

    Image::make($file, $driver)
        ->polygon([
            10,
            10,
            100,
            100,
            10,
            100,
        ])
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can draw a rectangle on an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_rectangle', $driver);

    Image::make($file, $driver)
        ->rectangle(10, 30, 100, 100, function ($draw) {
            $draw->background(Color::fuchsia());
            $draw->border(0);
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can rotate an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_rotate', $driver);

    Image::make($file, $driver)
        ->rotate(56, Color::fuchsia())
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected, 98);
    unlink($out);
})->with('drivers', 'baboon');

it('can rotate an image by a fraction of a degree', function ($driver) {
    prepare($this, '_', $driver);

    // a 1000px wide strip turned by 0.9 degrees grows to about 26px tall: cut to 0 degrees it would stay 10px
    $image = Image::canvas(1000, 10, Color::red(), $driver)->rotate(0.9);

    expect($image->height())->toBeGreaterThan(20);
})->with('drivers');

it('can resize canvas of an image small', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_resize_canvas_small', $driver);

    Image::make($file, $driver)
        ->resizeCanvas(200, 200, Position::CENTER, false, Color::fuchsia())
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('can resize canvas of an image big', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_resize_canvas_big', $driver);

    Image::make($file, $driver)
        ->resizeCanvas(800, 900, Position::CENTER, false, Color::fuchsia())
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('can sharpen an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_sharpen', $driver);

    Image::make($file, $driver)
        ->sharpen()
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'baboon');

it('can write text on image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_base_text', $driver);

    Image::make($file, $driver)
        ->text('Hello World!', 100, 100, function (Text $text) use ($driver) {
            if ($driver === Backend::GD) {
                $text->font(5);
            }
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('can write text ttf on image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_base_text_ttf', $driver);

    Image::make($file, $driver)
        ->text('Hello World!', 100, 200, function (Text $text) {
            $text->angle(-30)
                ->color(Color::gold())
                ->size(24);
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('can trim an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_trim_tolerance_80', $driver);

    Image::make($file, $driver)
        ->trim(tolerance: 80)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('can trim around content away from the centre', function ($driver) {
    prepare($this, '_', $driver);

    $image = Image::canvas(400, 100, backend: $driver)
        ->rectangle(10, 10, 40, 30, fn ($rectangle) => $rectangle->background(Color::red()))
        ->trim(TrimFrom::TRANSPARENT);

    expect($image->width())->toBeBetween(31, 32)
        ->and($image->height())->toBeBetween(21, 22);
})->with('drivers');

it('trims only the given sides', function ($driver, ?array $sides, int $feather, array $size, array $corner) {
    prepare($this, '_', $driver);

    // a red 60x50 rectangle at 40,30
    $image = Image::canvas(300, 200, backend: $driver)
        ->insert(Image::canvas(60, 50, Color::rgb(255, 0, 0), $driver), Position::TOP_LEFT, 40, 30)
        ->trim(TrimFrom::TRANSPARENT, $sides, feather: $feather);

    // where the top-left corner of the rectangle ends up
    [$x, $y] = $corner;
    $red = fn (int $x, int $y) => $image->pickColor($x, $y)->toHex() === '#ff0000';

    expect([$image->width(), $image->height()])->toBe($size)
        ->and($red($x, $y))->toBeTrue()
        ->and($x === 0 || !$red($x - 1, $y))->toBeTrue()
        ->and($y === 0 || !$red($x, $y - 1))->toBeTrue();
})->with('drivers', [
    'top' => [[Position::TOP], 0, [300, 170], [40, 0]],
    'bottom' => [[Position::BOTTOM], 0, [300, 80], [40, 30]],
    'left' => [[Position::LEFT], 0, [260, 200], [0, 30]],
    'right' => [[Position::RIGHT], 0, [100, 200], [40, 30]],
    'top and left' => [[Position::TOP, Position::LEFT], 0, [260, 170], [0, 0]],
    'bottom and right' => [[Position::BOTTOM, Position::RIGHT], 0, [100, 80], [40, 30]],
    'left with a feather' => [[Position::LEFT], 5, [265, 200], [5, 30]],
    'right with a feather' => [[Position::RIGHT], 5, [105, 200], [40, 30]],
    'all with a feather past the edges' => [null, 50, [150, 130], [40, 30]],
]);

it('leaves an image with nothing to trim as it is', function ($driver) {
    prepare($this, '_', $driver);

    $image = Image::canvas(300, 200, backend: $driver)->trim(TrimFrom::TRANSPARENT, Position::TOP);

    expect([$image->width(), $image->height()])->toBe([300, 200]);
})->with('drivers');

it('can output an image as base64 with png', function ($driver, $file) {
    prepare($this, '_', $driver);
    $b64 = Image::make($file, $driver)->base64();
    expect($b64)->toStartWith('data:image/png;base64,iVBORw0KGgo');
})->with('drivers', 'tile');

it('can output an image as base64 with jpg', function ($driver, $file) {
    prepare($this, '_', $driver);
    $b64 = Image::make($file, $driver)->base64(\SergiX44\ImageZen\Format::JPG);
    expect($b64)->toStartWith('data:image/jpeg;base64,/9j/');
})->with('drivers', 'tile');

it('it can load a data uri string', function ($driver, $file) {
    prepare($this, '_', $driver);
    $b64 = Image::make($file, $driver)->base64(\SergiX44\ImageZen\Format::JPG);
    expect($b64)->toStartWith('data:image/jpeg;base64,/9j/');

    $image = Image::make($b64, $driver);
    expect($image->width())->toBe(16)->and($image->height())->toBe(16);
})->with('drivers', 'tile');

it('can load image bytes', function ($driver, $file) {
    prepare($this, '_', $driver);

    $image = Image::make(file_get_contents($file), $driver);

    expect($image->width())->toBe(16)
        ->and($image->height())->toBe(16)
        ->and($image->basePath())->toBeNull();
})->with('drivers', 'tile');

it('can draw a text with a background', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_with_text_background', $driver);

    Image::make($file, $driver)
        ->text("Hello World!", 100, 100, function (Text $text) {
            $text->size(18)
                ->background(Color::fuchsia());
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('can draw a text with a background with new lines', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_with_text_background_newlines', $driver);

    Image::make($file, $driver)
        ->text("Hello\nWorld!\nMore strings!", 100, 100, function (Text $text) {
            $text->size(80)
                ->background(Color::fuchsia());
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('can draw a text with a background with new lines and interline', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_with_text_background_newlines_interline', $driver);

    Image::make($file, $driver)
        ->text("Hello\nWorld!\nMore strings!", 100, 100, function (Text $text) {
            $text->size(80)
                ->interline(1.2)
                ->background(Color::fuchsia());
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('can draw a text with a stroke', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_with_text_stroke', $driver);

    Image::make($file, $driver)
        ->text("Hello World!", 100, 100, function (Text $text) {
            $text->size(80)
                ->color(Color::gold())
                ->background(Color::white())
                ->stroke(3, Color::fuchsia());
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('can draw a text with a shadow', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_with_text_shadow', $driver);

    Image::make($file, $driver)
        ->text("Hello World!", 100, 100, function (Text $text) {
            $text->size(80)
                ->color(Color::gold())
                ->shadow(3, 3, Color::blue());
        })
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);
    unlink($out);
})->with('drivers', 'fruit');

it('places multi-line text where its alignment says', function ($driver) {
    prepare($this, '_', $driver);

    $write = fn (Position $align) => Image::canvas(300, 600, backend: $driver)
        ->text("I\nI\nI", 150, 300, fn (Text $text) => $text->size(80)->align($align));
    // the left, top, right and bottom edges of the ink: an opaque pixel in a corner keeps that corner when trimming
    $ink = function (Image $image): array {
        [$width, $height] = [$image->width(), $image->height()];
        $fromTopLeft = (clone $image)->pixel(Color::black(), $width - 1, $height - 1)->trim(TrimFrom::TRANSPARENT);
        $toBottomRight = (clone $image)->pixel(Color::black(), 0, 0)->trim(TrimFrom::TRANSPARENT);

        return [$width - $fromTopLeft->width(), $height - $fromTopLeft->height(), $toBottomRight->width(), $toBottomRight->height()];
    };

    [$left, $top, $right] = $ink($write(Position::TOP));
    expect(($left + $right) / 2)->toBeBetween(145, 155)
        ->and($top)->toBeBetween(300, 325);

    [, $top, , $bottom] = $ink($write(Position::CENTER));
    expect(($top + $bottom) / 2)->toBeBetween(295, 305);

    [$left, , $right, $bottom] = $ink($write(Position::BOTTOM));
    expect(($left + $right) / 2)->toBeBetween(145, 155)
        ->and($bottom)->toBeBetween(275, 301);

    // by default the first baseline is on y, with the capital letter above it
    [, $top] = $ink($write(Position::TOP_LEFT));
    expect($top)->toBeBetween(240, 250);
})->with('drivers');

it('can fit a text in a box', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_with_text_fit', $driver);

    Image::make($file, $driver)
        ->rectangle(100, 100, 200, 200, function ($draw) {
            $draw->border(1, Color::fuchsia());
        })
        ->fitText(
            "Hello World!",
            new \SergiX44\ImageZen\Draws\Size(100, 100, new \SergiX44\ImageZen\Shapes\Point(100, 100)),
            function (Text $text) {
                $text->size(72)
                    ->color(Color::gold());
            }
        )
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected, 95);
    unlink($out);
})->with('drivers', 'fruit');


it('can fit a text in a box with multi lines', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_with_text_fit_multiline', $driver);

    Image::make($file, $driver)
        ->rectangle(100, 100, 200, 200, function ($draw) {
            $draw->border(1, Color::fuchsia());
        })
        ->fitText(
            "Hello World!\nMore strings!\nAnd more longer and longer!\nmany\nmany\nmore and more\nlines",
            new \SergiX44\ImageZen\Draws\Size(100, 100, new \SergiX44\ImageZen\Shapes\Point(100, 100)),
            function (Text $text) {
                $text->size(72)
                    ->color(Color::gold());
            }
        )
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected, 95);
    unlink($out);
})->with('drivers', 'fruit');

it('fits a text in the height of the box', function ($driver) {
    prepare($this, '_', $driver);

    $image = Image::canvas(400, 100, backend: $driver)
        ->fitText('Hello', new Size(400, 20, new Point(10, 10)), fn (Text $text) => $text->size(72))
        ->trim(TrimFrom::TRANSPARENT);

    expect($image->height())->toBeLessThanOrEqual(20);
})->with('drivers');

it('stops shrinking a text that cannot fit at the smallest size', function ($driver) {
    prepare($this, '_', $driver);

    $image = Image::canvas(400, 100, backend: $driver)
        ->fitText('Hello', new Size(400, 1, new Point(10, 10)), fn (Text $text) => $text->size(72))
        ->trim(TrimFrom::TRANSPARENT);

    expect($image->height())->toBeLessThan(10);
})->with('drivers');

it('can wrap and align a text that fits a box', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_with_text_fit_wrapped', $driver);

    Image::make($file, $driver)
        ->rectangle(20, 20, 380, 280, fn ($draw) => $draw->border(1, Color::fuchsia()))
        ->fitText(
            "Hello World! This text wraps in the box\nand breaks on newlines",
            new Size(360, 260, new Point(20, 20)),
            fn (Text $text) => $text->size(12)
                ->color(Color::gold())
                ->stroke(2, Color::black())
                ->shadow(4, 4, Color::blue())
                ->align(Position::CENTER)
                ->wrap()
                ->fit(max: 80)
        )
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected, 95);
    unlink($out);
})->with('drivers', 'fruit');

// the left, top, right and bottom edges of the ink: an opaque pixel in a corner keeps that corner when trimming
function inkEdges(Image $image): array
{
    [$width, $height] = [$image->width(), $image->height()];
    $fromTopLeft = (clone $image)->pixel(Color::black(), $width - 1, $height - 1)->trim(TrimFrom::TRANSPARENT);
    $toBottomRight = (clone $image)->pixel(Color::black(), 0, 0)->trim(TrimFrom::TRANSPARENT);

    return [$width - $fromTopLeft->width(), $height - $fromTopLeft->height(), $toBottomRight->width(), $toBottomRight->height()];
}

it('wraps the text fitting a box between words and aligns every line', function ($driver) {
    prepare($this, '_', $driver);

    $write = fn (Position $align, bool $wrap = true) => Image::canvas(600, 600, backend: $driver)
        ->fitText('Lorem ipsum dolor sit amet consectetur', new Size(200, 400, new Point(100, 100)), fn (Text $text) => $text->size(30)->fit(max: 30)->align($align)->wrap($wrap));

    [$left, $top, $right, $bottom] = inkEdges($write(Position::TOP_LEFT));
    expect($left)->toBeBetween(100, 105)
        ->and($right)->toBeLessThanOrEqual(303)
        ->and($top)->toBeBetween(100, 115)
        ->and($bottom - $top)->toBeGreaterThan(80); // three lines

    [$left, $top, $right, $bottom] = inkEdges($write(Position::BOTTOM_RIGHT));
    expect($right)->toBeBetween(290, 303)
        ->and($left)->toBeGreaterThanOrEqual(100)
        ->and($bottom)->toBeBetween(480, 501);

    [$left, $top, $right, $bottom] = inkEdges($write(Position::CENTER));
    expect(($left + $right) / 2)->toBeBetween(190, 210)
        ->and(($top + $bottom) / 2)->toBeBetween(290, 310);

    // without wrapping the text stays on one line, made smaller to fit the width
    [, $top, $right, $bottom] = inkEdges($write(Position::TOP_LEFT, false));
    expect($right)->toBeLessThanOrEqual(303)
        ->and($bottom - $top)->toBeLessThan(25);
})->with('drivers');

it('grows the text fitting a box when it has a max size', function ($driver) {
    prepare($this, '_', $driver);

    $write = fn (Closure $style) => Image::canvas(600, 300, backend: $driver)
        ->fitText("Hello\nWorld", new Size(500, 200, new Point(50, 50)), fn (Text $text) => $style($text->size(12)));

    [$left, $top, $right, $bottom] = inkEdges($write(fn (Text $text) => $text->fit()));
    expect($bottom - $top)->toBeGreaterThan(120)
        ->and($top)->toBeGreaterThanOrEqual(50)
        ->and($bottom)->toBeLessThanOrEqual(251)
        ->and($left)->toBeGreaterThanOrEqual(50)
        ->and($right)->toBeLessThanOrEqual(551);

    // the max size caps the growth
    [, $top, , $bottom] = inkEdges($write(fn (Text $text) => $text->fit(max: 20)));
    expect($bottom - $top)->toBeLessThan(45);
})->with('drivers');

it('shrinks the text fitting a box down to the min size', function ($driver) {
    prepare($this, '_', $driver);

    $write = fn (int $min) => Image::canvas(600, 300, backend: $driver)
        ->fitText('Hello World', new Size(100, 5, new Point(50, 50)), fn (Text $text) => $text->size(60)->wrap()->fit(min: $min));

    [$left, , $right] = inkEdges($write(1));
    expect($right - $left)->toBeLessThan(30);

    // at the min size the text overflows the box, wrapped on two lines
    [, $top, , $bottom] = inkEdges($write(30));
    expect($bottom - $top)->toBeGreaterThan(50);
})->with('drivers');

it('rejects a fit with a max below the min', function () {
    (new \SergiX44\ImageZen\Drivers\Gd\GdText('x'))->fit(min: 10, max: 5);
})->throws(InvalidArgumentException::class);

it('can distort a text that fits a box on top of an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_with_text_fit_distorted', $driver);

    $label = Image::canvas(300, 150, backend: $driver)
        ->fitText('Hello World! A text in perspective', new Size(280, 120, new Point(10, 15)), fn (Text $text) => $text->size(12)
            ->color(Color::gold())
            ->stroke(2, Color::black())
            ->shadow(3, 3, Color::blue())
            ->align(Position::CENTER)
            ->wrap()
            ->fit(max: 80));

    Image::make($file, $driver)
        ->distort($label, new Point(60, 40), new Point(340, 80), new Point(320, 260), new Point(80, 230))
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected, 95);
    unlink($out);
})->with('drivers', 'fruit');

it('can distort a framed text with diagonal lines under it on top of an image', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'fruit_with_framed_text_fit_distorted', $driver);

    $label = Image::canvas(300, 150, backend: $driver);

    // parallel diagonal lines at 45 degrees, clipped to the label: they show how the perspective bends the spacing
    for ($start = -140; $start < 300; $start += 20) {
        [$x1, $y1] = $start < 0 ? [0, -$start] : [$start, 0];
        [$x2, $y2] = $start + 149 > 299 ? [299, 299 - $start] : [$start + 149, 149];
        $label->line($x1, $y1, $x2, $y2, fn ($line) => $line->color(Color::white()));
    }

    $label->rectangle(1, 1, 298, 148, fn ($rectangle) => $rectangle->border(3, Color::fuchsia()))
        ->fitText('Hello World! A text in perspective', new Size(280, 120, new Point(10, 15)), fn (Text $text) => $text->size(12)
            ->color(Color::gold())
            ->stroke(2, Color::black())
            ->shadow(3, 3, Color::blue())
            ->align(Position::CENTER)
            ->wrap()
            ->fit(max: 80));

    Image::make($file, $driver)
        ->distort($label, new Point(60, 40), new Point(340, 80), new Point(320, 260), new Point(80, 230))
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected, 95);
    unlink($out);
})->with('drivers', 'fruit');

it('keeps a distorted text that fits a box inside its corners', function ($driver) {
    prepare($this, '_', $driver);

    $label = Image::canvas(300, 100, backend: $driver)
        ->fitText('Hello World', new Size(300, 100, new Point(0, 0)), fn (Text $text) => $text->size(12)->align(Position::CENTER)->fit());

    $image = Image::canvas(400, 300, backend: $driver)
        ->distort($label, new Point(60, 40), new Point(340, 70), new Point(320, 260), new Point(80, 230));

    [$left, $top, $right, $bottom] = inkEdges($image);
    expect($left)->toBeGreaterThanOrEqual(60)
        ->and($top)->toBeGreaterThanOrEqual(40)
        ->and($right)->toBeLessThanOrEqual(341)
        ->and($bottom)->toBeLessThanOrEqual(261)
        // the text grew to fill most of the box before being distorted
        ->and($right - $left)->toBeGreaterThan(180)
        ->and($bottom - $top)->toBeGreaterThan(50);
})->with('drivers');

it('distorts the background of a text that fits a box, keeping the rest transparent', function ($driver) {
    prepare($this, '_', $driver);

    // a line 75 pixels tall in the middle of the label, transparent above and below it
    $label = Image::canvas(200, 100, backend: $driver)
        ->fitText('MMMM', new Size(200, 100, new Point(0, 0)), fn (Text $text) => $text->size(12)
            ->color(Color::red())
            ->background(Color::red())
            ->align(Position::CENTER)
            ->fit());

    $image = Image::canvas(400, 300, Color::white(), $driver)
        ->distort($label, new Point(100, 50), new Point(300, 50), new Point(350, 250), new Point(50, 250));

    expect($image->pickColor(200, 150)->toHex())->toBe('#ff0000')
        // the transparent top of the label, inside the corners
        ->and($image->pickColor(200, 54)->green)->toBeGreaterThan(200)
        // outside the corners
        ->and($image->pickColor(200, 40)->toHex())->toBe('#ffffff')
        ->and($image->pickColor(20, 150)->toHex())->toBe('#ffffff');
})->with('drivers');

it('returns an http response', function ($driver, $file) {
    prepare($this, '_', $driver);
    $response = Image::make($file, $driver)->response();
    expect($response->getStatusCode())->toBe(200);
})->with('drivers', 'tile');

it('can open a remote image', function ($driver) {
    prepare($this, '_', $driver);
    $image = Image::make('https://via.placeholder.com/150', $driver);
    expect($image->width())->toBe(150)->and($image->height())->toBe(150);
})->with('drivers');
