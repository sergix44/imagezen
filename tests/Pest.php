<?php

// Custom asserts

use SapientPro\ImageComparator\ImageComparator;

// Perceptual hash only: compare() also weighs the average RGB, which ignores alpha
// and scores identical transparent images as different.
// Each of the 64 hash bits is worth 1.5625%: the default of 96 tolerates 2 bits flipped by
// rendering differences between GD/ImageMagick versions.
expect()->extend('imageSimilarTo', function ($expected, $threshold = 96) {
    $imageComparator = new ImageComparator();
    $similarity = $imageComparator->compareHashStrings(
        $imageComparator->convertHashToBinaryString($imageComparator->hashImage($expected)),
        $imageComparator->convertHashToBinaryString($imageComparator->hashImage($this->value)),
    );
    expect($similarity)->toBeGreaterThanOrEqual(
        $threshold,
        "Images are not similar enough (expected: $threshold, actual: $similarity)."
    );

    return $this;
});

// Helpers

function prepare($instance, string $name, SergiX44\ImageZen\Backend $backend, string $ext = 'png'): array
{
    if (!$backend->getDriver()->isAvailable()) {
        $instance->markTestSkipped("{$backend->name()} is not available.");
    }

    $out = __DIR__."/Tmp/{$backend->name()}/$name.$ext";
    $expected = __DIR__."/Images/{$backend->name()}/$name.$ext";

    return [$out, $expected];
}

// Datasets
dataset('backends', [
    [SergiX44\ImageZen\Backend::IMAGICK],
    [SergiX44\ImageZen\Backend::GD],
    [SergiX44\ImageZen\Backend::VIPS],
]);

dataset('baboon', [
    [__DIR__ . '/Images/baboon.png'],
]);

dataset('tile', [
    [__DIR__ . '/Images/tile.png'],
]);
dataset('fruit', [
    [__DIR__ . '/Images/fruit_tray.gif'],
]);
dataset('exif', [
    [__DIR__ . '/Images/exif.jpg'],
]);
dataset('orientation', [
    [__DIR__ . '/Images/orientation.jpg'],
]);
dataset('semi', [
    [__DIR__ . '/Images/semitransparent.png'],
]);
