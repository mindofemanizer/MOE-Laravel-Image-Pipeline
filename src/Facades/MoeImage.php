<?php

declare(strict_types=1);

namespace Moe\ImagePipeline\Facades;

use Illuminate\Support\Facades\Facade;
use Moe\ImagePipeline\ImagePipeline;

/**
 * @method static \Moe\ImagePipeline\ImagePipeline preset(string $name)
 * @method static \Moe\ImagePipeline\ImagePipeline width(int $px)
 * @method static \Moe\ImagePipeline\ImagePipeline height(int $px)
 * @method static \Moe\ImagePipeline\ImagePipeline fit(string $fit)
 * @method static \Moe\ImagePipeline\ImagePipeline quality(int $q)
 * @method static \Moe\ImagePipeline\ImagePipeline format(string $fmt)
 * @method static \Moe\ImagePipeline\ImagePipeline disk(string $disk)
 * @method static \Moe\ImagePipeline\ImagePipeline watermark(array|bool $cfg = true)
 * @method static \Moe\ImagePipeline\ImagePipeline stripMetadata(bool $strip = true)
 * @method static \Moe\ImagePipeline\ImagePipeline autoRotate(bool $rotate = true)
 * @method static \Moe\ImagePipeline\ImagePipeline withConversion(string $name, array $opts)
 * @method static \Moe\ImagePipeline\ImagePipeline onQueue(?string $queue = null, ?string $connection = null)
 * @method static string|array store(\Illuminate\Http\UploadedFile|string $source, string $directory)
 * @method static string process(\Illuminate\Http\UploadedFile|string $source)
 * @method static array toArray()
 *
 * @see \Moe\ImagePipeline\ImagePipeline
 */
class MoeImage extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'moe.image.pipeline';
    }

    /**
     * Setiap call ke facade harus mendapatkan instance baru,
     * supaya chain state tidak bocor antar request.
     */
    public static function getFacadeRoot(): ?object
    {
        return static::$app->make(static::getFacadeAccessor());
    }
}
