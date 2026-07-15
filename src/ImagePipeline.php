<?php

declare(strict_types=1);

namespace MOE\ImagePipeline;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use MOE\ImagePipeline\Exceptions\ImagePipelineException;
use MOE\ImagePipeline\Jobs\ProcessImageJob;
use MOE\ImagePipeline\Support\FilenameGenerator;
use MOE\ImagePipeline\Support\ImageProcessor;
use MOE\ImagePipeline\Support\PresetManager;

/**
 * Chainable image pipeline.
 *
 * Contoh:
 *   MoeImage::preset('avatar')->store($file, "staff/avatars/{$user->id}");
 *
 *   MoeImage::width(800)->quality(75)->format('webp')->disk('r2')
 *           ->store($file, 'banners');
 *
 *   [$main, $thumb] = MoeImage::preset('avatar')->store($file, $dir);
 */
class ImagePipeline
{
    /** @var array<string,mixed> */
    protected array $opts = [];

    /** @var array<string,array<string,mixed>> */
    protected array $conversions = [];

    protected ?string $disk = null;

    protected bool $queue = false;

    protected ?string $queueName = null;

    protected ?string $queueConnection = null;

    public function __construct(
        protected ConfigRepository $config,
        protected FilesystemFactory $filesystem,
        protected PresetManager $presets,
        protected ImageProcessor $processor,
    ) {
    }

    // ─────────────────────────────────────────────────────────────
    // Chainable setters
    // ─────────────────────────────────────────────────────────────

    public function preset(string $name): self
    {
        $resolved = $this->presets->resolve($name);

        // Conversions tergabung dari preset
        if (! empty($resolved['conversions']) && is_array($resolved['conversions'])) {
            foreach ($resolved['conversions'] as $convName => $convOpts) {
                $this->conversions[$convName] = $this->presets->mergeWithDefaults($convOpts);
            }
            unset($resolved['conversions']);
        }

        $this->opts = array_merge($this->opts, $resolved);

        return $this;
    }

    public function width(int $px): self
    {
        $this->opts['width'] = $px;
        return $this;
    }

    public function height(int $px): self
    {
        $this->opts['height'] = $px;
        return $this;
    }

    public function fit(string $fit): self
    {
        $allowed = ['cover', 'contain', 'scale-down', 'stretch'];
        if (! in_array($fit, $allowed, true)) {
            throw ImagePipelineException::invalidFit($fit);
        }
        $this->opts['fit'] = $fit;
        return $this;
    }

    public function quality(int $q): self
    {
        $this->opts['quality'] = max(0, min(100, $q));
        return $this;
    }

    public function format(string $fmt): self
    {
        $this->opts['format'] = strtolower($fmt);
        return $this;
    }

    public function disk(string $disk): self
    {
        $this->disk = $disk;
        return $this;
    }

    public function watermark(array|bool $cfg = true): self
    {
        if ($cfg === false) {
            $this->opts['watermark'] = ['enabled' => false];
            return $this;
        }

        $global = $this->config->get('moe-image.watermark', []);
        $merged = array_merge($global, is_array($cfg) ? $cfg : []);
        $merged['enabled'] = true;
        $this->opts['watermark'] = $merged;

        return $this;
    }

    public function stripMetadata(bool $strip = true): self
    {
        $this->opts['strip_metadata'] = $strip;
        return $this;
    }

    public function autoRotate(bool $rotate = true): self
    {
        $this->opts['auto_rotate'] = $rotate;
        return $this;
    }

    public function withConversion(string $name, array $opts): self
    {
        $this->conversions[$name] = $this->presets->mergeWithDefaults($opts);
        return $this;
    }

    public function onQueue(?string $queue = null, ?string $connection = null): self
    {
        $this->queue = true;
        $this->queueName = $queue ?? $this->config->get('moe-image.queue.queue', 'default');
        $this->queueConnection = $connection ?? $this->config->get('moe-image.queue.connection');
        return $this;
    }

    // ─────────────────────────────────────────────────────────────
    // Terminal actions
    // ─────────────────────────────────────────────────────────────

    /**
     * Proses + simpan gambar ke disk.
     *
     * @param  UploadedFile|string  $source  UploadedFile atau path absolute
     * @param  string  $directory  prefix folder di disk (mis. "products/abc")
     * @return string|array<string,string>  path tunggal atau ['main'=>..., 'thumb'=>...]
     */
    public function store(UploadedFile|string $source, string $directory): string|array
    {
        if ($source instanceof UploadedFile && ! $source->isValid()) {
            throw ImagePipelineException::invalidUpload();
        }

        $sourcePath = $source instanceof UploadedFile ? $source->getRealPath() : $source;
        $originalName = $source instanceof UploadedFile ? $source->getClientOriginalName() : basename($source);

        // Pastikan defaults ter-merge meski user belum panggil preset()
        $opts = $this->presets->mergeWithDefaults($this->opts);

        if ($this->queue) {
            return $this->dispatchQueue($sourcePath, $originalName, $directory, $opts);
        }

        return $this->processSync($sourcePath, $originalName, $directory, $opts);
    }

    /**
     * Hanya proses ke binary string, tanpa simpan. Berguna untuk testing / preview.
     */
    public function process(UploadedFile|string $source): string
    {
        $sourcePath = $source instanceof UploadedFile ? $source->getRealPath() : $source;
        $opts = $this->presets->mergeWithDefaults($this->opts);
        return $this->processor->process($sourcePath, $opts);
    }

    /**
     * Mengembalikan opts saat ini (debug helper).
     */
    public function toArray(): array
    {
        return [
            'opts'        => $this->presets->mergeWithDefaults($this->opts),
            'conversions' => $this->conversions,
            'disk'        => $this->disk ?? $this->config->get('moe-image.default_disk'),
            'queue'       => $this->queue,
        ];
    }

    // ─────────────────────────────────────────────────────────────
    // Internal
    // ─────────────────────────────────────────────────────────────

    protected function processSync(string $sourcePath, string $originalName, string $directory, array $opts): string|array
    {
        $disk = $this->resolveDisk();
        $directory = rtrim($directory, '/');
        $namer = $this->makeNamer();

        // Main image
        $mainBinary = $this->processor->process($sourcePath, $opts);
        $mainExt    = ImageProcessor::extensionFor($opts['format'] ?? 'webp');
        $mainName   = $namer->make($mainExt, $originalName);
        $mainPath   = $directory ? $directory . '/' . $mainName : $mainName;

        if (! $disk->put($mainPath, $mainBinary)) {
            throw ImagePipelineException::diskWriteFailed($mainPath);
        }

        if (empty($this->conversions)) {
            return $mainPath;
        }

        // Multi-conversion
        $result = ['main' => $mainPath];
        foreach ($this->conversions as $convName => $convOpts) {
            $binary = $this->processor->process($sourcePath, $convOpts);
            $ext    = ImageProcessor::extensionFor($convOpts['format'] ?? 'webp');
            $name   = $namer->make($ext, $originalName, $convName);
            $path   = $directory ? $directory . '/' . $name : $name;
            if (! $disk->put($path, $binary)) {
                throw ImagePipelineException::diskWriteFailed($path);
            }
            $result[$convName] = $path;
        }

        return $result;
    }

    protected function dispatchQueue(string $sourcePath, string $originalName, string $directory, array $opts): array
    {
        $tempDisk = $this->config->get('moe-image.queue.temp_disk', 'local');
        $tempPrefix = rtrim($this->config->get('moe-image.queue.temp_prefix', 'moe-image-tmp/'), '/');
        $tempName = $tempPrefix . '/' . time() . '_' . bin2hex(random_bytes(8));

        $contents = @file_get_contents($sourcePath);
        if ($contents === false) {
            throw ImagePipelineException::noSource();
        }
        $this->filesystem->disk($tempDisk)->put($tempName, $contents);

        $payload = [
            'temp_disk'    => $tempDisk,
            'temp_path'    => $tempName,
            'target_disk'  => $this->disk ?? $this->config->get('moe-image.default_disk'),
            'directory'    => $directory,
            'original'     => $originalName,
            'opts'         => $opts,
            'conversions'  => $this->conversions,
        ];

        $job = new ProcessImageJob($payload);
        if ($this->queueConnection) {
            $job->onConnection($this->queueConnection);
        }
        if ($this->queueName) {
            $job->onQueue($this->queueName);
        }

        Bus::dispatch($job);

        return [
            'queued'    => true,
            'temp_disk' => $tempDisk,
            'temp_path' => $tempName,
        ];
    }

    protected function resolveDisk()
    {
        $name = $this->disk ?? $this->config->get('moe-image.default_disk');
        return $this->filesystem->disk($name);
    }

    protected function makeNamer(): FilenameGenerator
    {
        return new FilenameGenerator(
            $this->config->get('moe-image.naming.pattern', '{time}_{random}{conv}.{ext}'),
            $this->config->get('moe-image.naming.conversion_separator', '_')
        );
    }
}
