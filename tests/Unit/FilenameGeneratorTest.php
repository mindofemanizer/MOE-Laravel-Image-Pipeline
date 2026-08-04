<?php

use Moe\ImagePipeline\Support\FilenameGenerator;

it('generates filename with default pattern', function () {
    $gen = new FilenameGenerator('{time}_{random}{conv}.{ext}');
    $name = $gen->make('webp', 'photo.jpg');

    expect($name)->toMatch('/^\d+_[a-zA-Z0-9]{10}\.webp$/');
});

it('appends conversion suffix', function () {
    $gen = new FilenameGenerator('{time}_{random}{conv}.{ext}', '_');
    $name = $gen->make('webp', 'photo.jpg', 'thumb');

    expect($name)->toContain('_thumb.webp');
});

it('shares same base between main and conversion', function () {
    $gen = new FilenameGenerator('{time}_{random}{conv}.{ext}', '_');

    $main  = $gen->make('webp', 'photo.jpg');
    $thumb = $gen->make('webp', 'photo.jpg', 'thumb');

    $expectedThumb = preg_replace('/\.webp$/', '_thumb.webp', $main);
    expect($thumb)->toBe($expectedThumb);
});

it('gives independent bases for separate instances', function () {
    $a = (new FilenameGenerator('{time}_{random}.{ext}'))->make('webp');
    $b = (new FilenameGenerator('{time}_{random}.{ext}'))->make('webp');

    expect($a)->toMatch('/^\d+_[a-zA-Z0-9]{10}\.webp$/');
    expect($b)->toMatch('/^\d+_[a-zA-Z0-9]{10}\.webp$/');
});

it('uses original name', function () {
    $gen = new FilenameGenerator('{original}_{random}.{ext}');
    $name = $gen->make('webp', 'My Photo.JPG');

    expect($name)->toStartWith('my-photo_');
    expect($name)->toEndWith('.webp');
});
