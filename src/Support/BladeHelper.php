<?php

declare(strict_types=1);

namespace MOE\ImagePipeline\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Helper untuk blade directive @moeImage($path, $disk = null).
 *
 * Contoh penggunaan di blade:
 *   <img src="@moeImage($user->avatar)" />
 *   <img src="@moeImage($user->avatar, 'r2')" />
 */
class BladeHelper
{
    /**
     * @param string|null $path
     * @param string|null $disk
     * @return string
     */
    public static function url(?string $path, ?string $disk = null): string
    {
        if (! $path) {

            return '';
        }

        $diskName = $disk ?? config('moe-image.default_disk');

        try {

            return Storage::disk($diskName)->url($path);
        } catch (\Throwable) {

            return $path;
        }
    }
}
