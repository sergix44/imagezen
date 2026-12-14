<?php

use SergiX44\ImageZen\Backend;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Drivers\Gd\GdText;
use SergiX44\ImageZen\Drivers\Imagick\ImagickText;
use SergiX44\ImageZen\Drivers\Vips\VipsText;

it('gets the same text sizes across backends', function (Backend $backend, string $textClass) {
    foreach ([Backend::GD, $backend] as $compared) {
        if (!$compared->getDriver()->isAvailable()) {
            $this->markTestSkipped("{$compared->name()} is not available.");
        }
    }

    $gdbox = (new GdText('Hello World'))->getBox();
    $box = (new $textClass('Hello World'))->getBox();

    // sadly the box computation is not exactly the same across backends and OSes
    // so we have to allow a small margin of error
    $marginError = 6;
    expect($gdbox->lowerLeft->x)->toBeBetween($box->lowerLeft->x - $marginError, $box->lowerLeft->x + $marginError)
        ->and($gdbox->lowerLeft->y)->toBeBetween($box->lowerLeft->y - $marginError, $box->lowerLeft->y + $marginError)
        ->and($gdbox->lowerRight->x)->toBeBetween($box->lowerRight->x - $marginError, $box->lowerRight->x + $marginError)
        ->and($gdbox->lowerRight->y)->toBeBetween($box->lowerRight->y - $marginError, $box->lowerRight->y + $marginError)
        ->and($gdbox->upperLeft->x)->toBeBetween($box->upperLeft->x - $marginError, $box->upperLeft->x + $marginError)
        ->and($gdbox->upperLeft->y)->toBeBetween($box->upperLeft->y - $marginError, $box->upperLeft->y + $marginError)
        ->and($gdbox->upperRight->x)->toBeBetween($box->upperRight->x - $marginError, $box->upperRight->x + $marginError)
        ->and($gdbox->upperRight->y)->toBeBetween($box->upperRight->y - $marginError, $box->upperRight->y + $marginError);
})->with([
    'imagick' => [Backend::IMAGICK, ImagickText::class],
    'vips' => [Backend::VIPS, VipsText::class],
]);

it('measures a box with a positive width and height', function () {
    $size = (new Size(10, 20))->getBox()->getSize();

    expect($size->width)->toBe(10)
        ->and($size->height)->toBe(20);
});
