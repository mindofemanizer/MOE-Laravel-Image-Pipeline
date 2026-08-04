<?php

namespace Moe\ImagePipeline\Tests;

use Moe\ImagePipeline\ImagePipelineServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            ImagePipelineServiceProvider::class,
            \Intervention\Image\Laravel\ServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'MoeImage' => \Moe\ImagePipeline\Facades\MoeImage::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('filesystems.default', 'local');
        $app['config']->set('filesystems.disks.testing', [
            'driver' => 'local',
            'root'   => sys_get_temp_dir() . '/moe-image-tests',
        ]);
        $app['config']->set('moe-image.default_disk', 'testing');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $root = sys_get_temp_dir() . '/moe-image-tests';
        if (! is_dir($root)) {
            mkdir($root, 0777, true);
        }
    }

    protected function fixturePath(string $name = 'sample.jpg'): string
    {
        $path = __DIR__ . '/Fixtures/' . $name;
        if (! file_exists($path)) {
            $this->generateFixture($path);
        }
        return $path;
    }

    /**
     * Generate fixture JPEG sederhana (1000x800 solid color) on the fly.
     */
    protected function generateFixture(string $path): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD extension diperlukan untuk generate fixture.');
        }

        $img = imagecreatetruecolor(1000, 800);
        $bg = imagecolorallocate($img, 100, 150, 200);
        imagefill($img, 0, 0, $bg);
        imagejpeg($img, $path, 90);
        imagedestroy($img);
    }
}
