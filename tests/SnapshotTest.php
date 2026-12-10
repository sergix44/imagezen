<?php

use SergiX44\ImageZen\Image;

it('can create a snapshot', function ($driver, $file) {
    [$out, $expected] = prepare($this, 'baboon_blur', $driver);

    $img = Image::make($file, $driver)->backup();
    $img->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($file);

    $img->blur();
    $img->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($expected);

    $img->reset();
    $img->save($out, quality: 100);

    expect($out)
        ->toBeFile()
        ->imageSimilarTo($file);

    unlink($out);
})->with('drivers', 'baboon');
