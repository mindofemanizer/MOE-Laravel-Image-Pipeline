<?php

declare(strict_types=1);

namespace Moe\ImagePipeline\Support;

use Illuminate\Support\Str;

/**
 * Render naming pattern → filename.
 *
 * `{time}` dan `{random}` di-cache per instance supaya semua conversion
 * dalam satu store() call berbagi base filename yang sama, hanya berbeda
 * di suffix `{conv}`. Ini penting untuk:
 *   1. Korelasi file: caller dapat menurunkan path thumb dari path main
 *      cukup dengan menyisipkan suffix konversi.
 *   2. Bersih-bersih file: hapus seluruh varian cukup dengan pola nama
 *      yang sama, tanpa perlu menyimpan setiap path varian secara terpisah.
 */
class FilenameGenerator
{
    protected ?string $cachedTime = null;

    protected ?string $cachedRandom = null;

    protected ?string $cachedFallbackHash = null;

    /**
     * @return void
     */
    public function __construct(protected string $pattern, protected string $separator = '_')
    {
    }

    /**
     * @param string $ext
     * @param string|null $originalName
     * @param string|null $conversion
     * @return string
     */
    public function make(string $ext, ?string $originalName = null, ?string $conversion = null): string
    {
        $vars = [
            '{time}'     => $this->cachedTime ??= (string) time(),
            '{random}'   => $this->cachedRandom ??= Str::random(10),
            '{hash}'     => $originalName
                ? md5($originalName)
                : ($this->cachedFallbackHash ??= Str::random(8)),
            '{original}' => $originalName ? Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) : 'image',
            '{ext}'      => $ext,
            '{conv}'     => $conversion ? $this->separator . $conversion : '',
        ];

        return strtr($this->pattern, $vars);
    }
}
