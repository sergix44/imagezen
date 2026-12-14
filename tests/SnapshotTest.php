<?php

use SergiX44\ImageZen\Image;

it('can create a snapshot', function ($backend, $file) {
    [$out, $expected] = prepare($this, 'baboon_blur', $backend);

    $img = Image::make($file, $backend)->backup();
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
})->with('backends', 'baboon');
