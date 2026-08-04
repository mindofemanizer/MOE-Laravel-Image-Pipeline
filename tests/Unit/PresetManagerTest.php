<?php

use Moe\ImagePipeline\Exceptions\ImagePipelineException;
use Moe\ImagePipeline\Support\PresetManager;

it('resolves known preset', function () {
    /** @var PresetManager $pm */
    $pm = $this->app->make(PresetManager::class);

    $opts = $pm->resolve('avatar');

    expect($opts['width'])->toBe(512);
    expect($opts['height'])->toBe(512);
    expect($opts['fit'])->toBe('cover');
    expect($opts['format'])->toBe('webp');
    expect($opts['quality'])->toBe(85);
});

it('throws for unknown preset', function () {
    expect(fn () => $this->app->make(PresetManager::class)->resolve('nonexistent'))
        ->toThrow(ImagePipelineException::class);
});

it('merges defaults', function () {
    $pm = $this->app->make(PresetManager::class);
    $opts = $pm->mergeWithDefaults(['width' => 100]);

    expect($opts['width'])->toBe(100);
    expect($opts['format'])->toBe('webp');
    expect($opts['quality'])->toBe(80);
});
