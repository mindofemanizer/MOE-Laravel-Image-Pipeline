<?php

use Illuminate\Support\Facades\Storage;
use Moe\ImagePipeline\Facades\MoeImage;

it('stores with preset', function () {
    Storage::fake('testing');

    $path = MoeImage::preset('banner')
        ->disk('testing')
        ->store($this->fixturePath(), 'banners');

    expect($path)->toBeString();
    expect($path)->toStartWith('banners/');
    expect($path)->toEndWith('.webp');
    Storage::disk('testing')->assertExists($path);
});

it('is chainable without preset', function () {
    Storage::fake('testing');

    $path = MoeImage::width(400)
        ->fit('cover')
        ->height(400)
        ->quality(70)
        ->format('jpg')
        ->disk('testing')
        ->store($this->fixturePath(), 'misc');

    expect($path)->toEndWith('.jpg');
    Storage::disk('testing')->assertExists($path);
});

it('returns array for multi conversion', function () {
    Storage::fake('testing');

    $result = MoeImage::preset('avatar')
        ->disk('testing')
        ->store($this->fixturePath(), 'avatars/123');

    expect($result)->toBeArray();
    expect($result)->toHaveKey('main');
    expect($result)->toHaveKey('thumb');
    Storage::disk('testing')->assertExists($result['main']);
    Storage::disk('testing')->assertExists($result['thumb']);
});

it('adds extra output with withConversion', function () {
    Storage::fake('testing');

    $result = MoeImage::width(800)->format('webp')
        ->withConversion('tiny', ['width' => 32, 'height' => 32, 'fit' => 'cover'])
        ->disk('testing')
        ->store($this->fixturePath(), 'imgs');

    expect($result)->toBeArray();
    expect($result)->toHaveKey('tiny');
    expect($result['tiny'])->toContain('_tiny.');
});

it('returns fresh pipeline per call', function () {
    $a = MoeImage::width(100)->toArray();
    $b = MoeImage::width(500)->toArray();

    expect($a['opts']['width'])->toBe(100);
    expect($b['opts']['width'])->toBe(500);
});
