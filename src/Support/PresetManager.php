<?php

declare(strict_types=1);

namespace MOE\ImagePipeline\Support;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use MOE\ImagePipeline\Exceptions\ImagePipelineException;

/**
 * Resolve preset name → array opsi, merge dengan defaults.
 */
class PresetManager
{
    public function __construct(protected ConfigRepository $config)
    {
    }

    public function has(string $name): bool
    {
        return (bool) $this->config->get("moe-image.presets.{$name}");
    }

    /**
     * Resolve preset menjadi array opsi siap pakai (sudah merged dengan defaults & watermark global).
     */
    public function resolve(string $name): array
    {
        $preset = $this->config->get("moe-image.presets.{$name}");

        if (! is_array($preset)) {
            throw ImagePipelineException::presetNotFound($name);
        }

        return $this->mergeWithDefaults($preset);
    }

    /**
     * Merge sebuah array opsi mentah dengan defaults global.
     */
    public function mergeWithDefaults(array $opts): array
    {
        $defaults = $this->config->get('moe-image.defaults', []);

        // Watermark: ambil global jika preset tidak meng-override
        $globalWm = $this->config->get('moe-image.watermark', []);
        if (isset($opts['watermark']) && is_array($opts['watermark'])) {
            $opts['watermark'] = array_merge($globalWm, $opts['watermark']);
        } elseif (! empty($globalWm['enabled'])) {
            $opts['watermark'] = $globalWm;
        }

        return array_merge([
            'format'         => $defaults['format']         ?? 'webp',
            'quality'        => $defaults['quality']        ?? 80,
            'strip_metadata' => $defaults['strip_metadata'] ?? true,
            'auto_rotate'    => $defaults['auto_rotate']    ?? true,
        ], $opts);
    }

    /**
     * Ambil array conversions dari preset (atau dari opsi ad-hoc).
     */
    public function conversions(array $opts): array
    {
        return $opts['conversions'] ?? [];
    }
}
