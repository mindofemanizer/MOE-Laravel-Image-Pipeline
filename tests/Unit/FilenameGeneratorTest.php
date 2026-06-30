<?php

namespace MOE\ImagePipeline\Tests\Unit;

use MOE\ImagePipeline\Support\FilenameGenerator;
use MOE\ImagePipeline\Tests\TestCase;

class FilenameGeneratorTest extends TestCase
{
    public function test_generates_filename_with_default_pattern(): void
    {
        $gen = new FilenameGenerator('{time}_{random}{conv}.{ext}');
        $name = $gen->make('webp', 'photo.jpg');

        $this->assertMatchesRegularExpression('/^\d+_[a-zA-Z0-9]{10}\.webp$/', $name);
    }

    public function test_appends_conversion_suffix(): void
    {
        $gen = new FilenameGenerator('{time}_{random}{conv}.{ext}', '_');
        $name = $gen->make('webp', 'photo.jpg', 'thumb');

        $this->assertStringContainsString('_thumb.webp', $name);
    }

    public function test_uses_original_name(): void
    {
        $gen = new FilenameGenerator('{original}_{random}.{ext}');
        $name = $gen->make('webp', 'My Photo.JPG');

        $this->assertStringStartsWith('my-photo_', $name);
        $this->assertStringEndsWith('.webp', $name);
    }
}
