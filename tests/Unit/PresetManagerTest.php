<?php

namespace MOE\ImagePipeline\Tests\Unit;

use MOE\ImagePipeline\Exceptions\ImagePipelineException;
use MOE\ImagePipeline\Support\PresetManager;
use MOE\ImagePipeline\Tests\TestCase;

class PresetManagerTest extends TestCase
{
    public function test_resolves_known_preset(): void
    {
        /** @var PresetManager $pm */
        $pm = $this->app->make(PresetManager::class);

        $opts = $pm->resolve('avatar');

        $this->assertSame(512, $opts['width']);
        $this->assertSame(512, $opts['height']);
        $this->assertSame('cover', $opts['fit']);
        $this->assertSame('webp', $opts['format']);
        $this->assertSame(85, $opts['quality']);
    }

    public function test_throws_for_unknown_preset(): void
    {
        $this->expectException(ImagePipelineException::class);
        $this->app->make(PresetManager::class)->resolve('nonexistent');
    }

    public function test_merges_defaults(): void
    {
        $pm = $this->app->make(PresetManager::class);
        $opts = $pm->mergeWithDefaults(['width' => 100]);

        $this->assertSame(100, $opts['width']);
        $this->assertSame('webp', $opts['format']);
        $this->assertSame(80, $opts['quality']);
    }
}
