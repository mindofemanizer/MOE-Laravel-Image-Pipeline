<?php

namespace MOE\ImagePipeline\Tests\Feature;

use Illuminate\Support\Facades\Storage;
use MOE\ImagePipeline\Facades\MoeImage;
use MOE\ImagePipeline\Tests\TestCase;

class ImagePipelineTest extends TestCase
{
    public function test_stores_with_preset(): void
    {
        Storage::fake('testing');

        $path = MoeImage::preset('banner')
            ->disk('testing')
            ->store($this->fixturePath(), 'banners');

        $this->assertIsString($path);
        $this->assertStringStartsWith('banners/', $path);
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('testing')->assertExists($path);
    }

    public function test_chainable_without_preset(): void
    {
        Storage::fake('testing');

        $path = MoeImage::width(400)
            ->fit('cover')
            ->height(400)
            ->quality(70)
            ->format('jpg')
            ->disk('testing')
            ->store($this->fixturePath(), 'misc');

        $this->assertStringEndsWith('.jpg', $path);
        Storage::disk('testing')->assertExists($path);
    }

    public function test_multi_conversion_returns_array(): void
    {
        Storage::fake('testing');

        $result = MoeImage::preset('avatar')
            ->disk('testing')
            ->store($this->fixturePath(), 'avatars/123');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('main', $result);
        $this->assertArrayHasKey('thumb', $result);
        Storage::disk('testing')->assertExists($result['main']);
        Storage::disk('testing')->assertExists($result['thumb']);
    }

    public function test_with_conversion_adds_extra_output(): void
    {
        Storage::fake('testing');

        $result = MoeImage::width(800)->format('webp')
            ->withConversion('tiny', ['width' => 32, 'height' => 32, 'fit' => 'cover'])
            ->disk('testing')
            ->store($this->fixturePath(), 'imgs');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('tiny', $result);
        $this->assertStringContainsString('_tiny.', $result['tiny']);
    }

    public function test_each_call_returns_fresh_pipeline(): void
    {
        $a = MoeImage::width(100)->toArray();
        $b = MoeImage::width(500)->toArray();

        $this->assertSame(100, $a['opts']['width']);
        $this->assertSame(500, $b['opts']['width']);
    }
}
