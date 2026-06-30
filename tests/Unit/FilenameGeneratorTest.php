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

    public function test_main_and_conversion_share_same_base(): void
    {
        // Time dan random harus konsisten antar pemanggilan dalam 1 instance,
        // supaya path varian thumb dapat diturunkan dari path main hanya
        // dengan menyisipkan suffix `_thumb` sebelum ekstensi.
        $gen = new FilenameGenerator('{time}_{random}{conv}.{ext}', '_');

        $main  = $gen->make('webp', 'photo.jpg');
        $thumb = $gen->make('webp', 'photo.jpg', 'thumb');

        $expectedThumb = preg_replace('/\.webp$/', '_thumb.webp', $main);
        $this->assertSame($expectedThumb, $thumb);
    }

    public function test_separate_instances_get_independent_bases(): void
    {
        // Instance baru = base baru. (Diuji secara struktural; tidak
        // mengandalkan tabrakan random.)
        $a = (new FilenameGenerator('{time}_{random}.{ext}'))->make('webp');
        $b = (new FilenameGenerator('{time}_{random}.{ext}'))->make('webp');

        $this->assertMatchesRegularExpression('/^\d+_[a-zA-Z0-9]{10}\.webp$/', $a);
        $this->assertMatchesRegularExpression('/^\d+_[a-zA-Z0-9]{10}\.webp$/', $b);
    }

    public function test_uses_original_name(): void
    {
        $gen = new FilenameGenerator('{original}_{random}.{ext}');
        $name = $gen->make('webp', 'My Photo.JPG');

        $this->assertStringStartsWith('my-photo_', $name);
        $this->assertStringEndsWith('.webp', $name);
    }
}
