<?php

declare(strict_types=1);

namespace MOE\ImagePipeline\Facades;

use Illuminate\Support\Facades\Facade;
use MOE\ImagePipeline\ImagePipeline;

/**
 * @method static \MOE\ImagePipeline\ImagePipeline preset(string $name)
 * @method static \MOE\ImagePipeline\ImagePipeline width(int $px)
 * @method static \MOE\ImagePipeline\ImagePipeline height(int $px)
 * @method static \MOE\ImagePipeline\ImagePipeline fit(string $fit)
 * @method static \MOE\ImagePipeline\ImagePipeline quality(int $q)
 * @method static \MOE\ImagePipeline\ImagePipeline format(string $fmt)
 * @method static \MOE\ImagePipeline\ImagePipeline disk(string $disk)
 * @method static \MOE\ImagePipeline\ImagePipeline watermark(array|bool $cfg = true)
 * @method static \MOE\ImagePipeline\ImagePipeline stripMetadata(bool $strip = true)
 * @method static \MOE\ImagePipeline\ImagePipeline autoRotate(bool $rotate = true)
 * @method static \MOE\ImagePipeline\ImagePipeline withConversion(string $name, array $opts)
 * @method static \MOE\ImagePipeline\ImagePipeline onQueue(?string $queue = null, ?string $connection = null)
 * @method static string|array store(\Illuminate\Http\UploadedFile|string $source, string $directory)
 * @method static string process(\Illuminate\Http\UploadedFile|string $source)
 * @method static array toArray()
 *
 * @see \MOE\ImagePipeline\ImagePipeline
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
