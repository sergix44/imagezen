<?php

use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Image;

it('can switch between backends', function (Backend $from, Backend $to, $file) {
    foreach ([$from, $to] as $backend) {
        if (!$backend->getDriver()->isAvailable()) {
            $this->markTestSkipped("{$backend->name()} is not available.");
        }
    }

    $filename = 'baboon_blur';

    $out = __DIR__ . "/Tmp/$filename.png";
    Image::make($file, $from)
        ->blur()
        ->switchTo($to)
        ->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo(__DIR__ . "/Images/{$from->name()}/$filename.png");

    unlink($out);
})->with([
    'gd to imagick' => [Backend::GD, Backend::IMAGICK],
    'imagick to gd' => [Backend::IMAGICK, Backend::GD],
    'gd to vips' => [Backend::GD, Backend::VIPS],
    'vips to gd' => [Backend::VIPS, Backend::GD],
])->with('baboon');
