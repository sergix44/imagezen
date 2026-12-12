<?php

/*
 * Renders the website images from static/img/logo.png with ImageZen itself:
 * the homepage method previews, the navbar mark, the favicon and the social card.
 *
 * Usage, from the repository root:
 *   php docs/scripts/generate-images.php [gd|imagick|vips]
 *
 * Without an argument it uses the first available backend among GD, Imagick and libvips.
 * libvips needs: php -d ffi.enable=true -d zend.max_allowed_stack_size=-1 docs/scripts/generate-images.php vips
 */

use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Draws\Flip;
use SergiX44\ImageZen\Format;
use SergiX44\ImageZen\Image;

require __DIR__.'/../../vendor/autoload.php';

$img = __DIR__.'/../static/img';

$available = [];
foreach (Backend::cases() as $case) {
    if ($case->getDriver()->isAvailable()) {
        $available[strtolower($case->name())] = $case;
    }
}

$backend = isset($argv[1]) ? ($available[strtolower($argv[1])] ?? null) : (reset($available) ?: null);

if ($backend === null) {
    fwrite(STDERR, 'Backend not available. Available: '.(implode(', ', array_keys($available)) ?: 'none')."\n");
    exit(1);
}

echo "Using {$backend->name()}\n";

// The homepage preview: one image per method, keyed as in src/components/MethodPreview.
$previews = [
    'original' => fn (Image $image) => $image,
    'greyscale' => fn (Image $image) => $image->greyscale(),
    'pixelate' => fn (Image $image) => $image->pixelate(16),
    'blur' => fn (Image $image) => $image->blur(12),
    'limitColors' => fn (Image $image) => $image->limitColors(4),
    'invert' => fn (Image $image) => $image->invert(),
    'flip' => fn (Image $image) => $image->flip(Flip::HORIZONTAL),
];

@mkdir("$img/preview");
foreach ($previews as $name => $alter) {
    $alter(Image::make("$img/logo.png", $backend)->resize(560, 560))
        ->save("$img/preview/$name.webp", Format::WEBP, 82);
    echo "preview/$name.webp\n";
}

// The meditating figure, for the navbar and the favicon.
$mark = Image::make("$img/logo.png", $backend)->crop(900, 900, 570, 560);
(clone $mark)->resize(128, 128)->save("$img/mark.png", Format::PNG);
(clone $mark)->resize(64, 64)->save("$img/favicon.png", Format::PNG);
echo "mark.png\nfavicon.png\n";

// The social card: the logo on a blurred, darkened copy of itself.
$logo = Image::make("$img/logo.png", $backend)->resize(560, 560);
Image::make("$img/logo.png", $backend)
    ->fit(1200, 630)
    ->heavyBlur(60)
    ->brightness(-35)
    ->insert($logo)
    ->save("$img/social-card.jpg", Format::JPG, 85);
echo "social-card.jpg\n";
