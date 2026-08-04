<?php

declare(strict_types=1);

namespace Moe\ImagePipeline\Exceptions;

use RuntimeException;

class ImagePipelineException extends RuntimeException
{
    /**
     * @return self
     */
    public static function presetNotFound(string $name): self
    {
        return new self("Preset '{$name}' tidak ditemukan di config moe-image.presets.");
    }

    /**
     * @return self
     */
    public static function invalidFormat(string $format): self
    {
        return new self("Format '{$format}' tidak didukung. Gunakan: webp, jpg, jpeg, png, avif.");
    }

    /**
     * @return self
     */
    public static function invalidFit(string $fit): self
    {
        return new self("Fit '{$fit}' tidak didukung. Gunakan: cover, contain, scale-down, stretch.");
    }

    /**
     * @return self
     */
    public static function noSource(): self
    {
        return new self('Tidak ada sumber gambar. Panggil ->fromFile() atau ->fromPath() dulu.');
    }

    /**
     * @return self
     */
    public static function diskNotFound(string $disk): self
    {
        return new self("Disk '{$disk}' tidak terdaftar di config/filesystems.php.");
    }

    /**
     * @return self
     */
    public static function diskWriteFailed(string $path): self
    {
        return new self("Gagal menulis file '{$path}' ke disk.");
    }

    /**
     * @return self
     */
    public static function invalidUpload(): self
    {
        return new self('Upload file tidak valid atau gagal diupload.');
    }
}
