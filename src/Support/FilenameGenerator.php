<?php

namespace MOE\ImagePipeline\Support;

use Illuminate\Support\Str;

/**
 * Render naming pattern → filename.
 */
class FilenameGenerator
{
    public function __construct(protected string $pattern, protected string $separator = '_')
    {
    }

    public function make(string $ext, ?string $originalName = null, ?string $conversion = null): string
    {
        $vars = [
            '{time}'     => (string) time(),
            '{random}'   => Str::random(10),
            '{hash}'     => $originalName ? md5($originalName) : Str::random(8),
            '{original}' => $originalName ? Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) : 'image',
            '{ext}'      => $ext,
            '{conv}'     => $conversion ? $this->separator . $conversion : '',
        ];

        return strtr($this->pattern, $vars);
    }
}
