<?php

declare(strict_types=1);

namespace Moe\ImagePipeline;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Moe\ImagePipeline\Exceptions\ImagePipelineException;
use Moe\ImagePipeline\Jobs\ProcessImageJob;
use Moe\ImagePipeline\Support\FilenameGenerator;
use Moe\ImagePipeline\Support\ImageProcessor;
use Moe\ImagePipeline\Support\PresetManager;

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

    /**
     * @param string $name
     * @return self
     * @throws \Moe\ImagePipeline\Exceptions\ImagePipelineException
     */
    public function preset(string $name): self
    {
        $resolved = $this->presets->resolve($name);

        if (! empty($resolved['conversions']) && is_array($resolved['conversions'])) {
            foreach ($resolved['conversions'] as $convName => $convOpts) {
                $this->conversions[$convName] = $this->presets->mergeWithDefaults($convOpts);
            }
            unset($resolved['conversions']);
        }

        $this->opts = array_merge($this->opts, $resolved);

        return $this;
    }

    /**
     * @param int $px
     * @return self
     */
    public function width(int $px): self
    {
        $this->opts['width'] = $px;

        return $this;
    }

    /**
     * @param int $px
     * @return self
     */
    public function height(int $px): self
    {
        $this->opts['height'] = $px;

        return $this;
    }

    /**
     * @param string $fit
     * @return self
     * @throws \Moe\ImagePipeline\Exceptions\ImagePipelineException
     */
    public function fit(string $fit): self
    {
        $allowed = ['cover', 'contain', 'scale-down', 'stretch'];
        if (! in_array($fit, $allowed, true)) {
            throw ImagePipelineException::invalidFit($fit);
        }
        $this->opts['fit'] = $fit;

        return $this;
    }

    /**
     * @param int $q
     * @return self
     */
    public function quality(int $q): self
    {
        $this->opts['quality'] = max(0, min(100, $q));

        return $this;
    }

    /**
     * @param string $fmt
     * @return self
     */
    public function format(string $fmt): self
    {
        $this->opts['format'] = strtolower($fmt);

        return $this;
    }

    /**
     * @param string $disk
     * @return self
     */
    public function disk(string $disk): self
    {
        $this->disk = $disk;

        return $this;
    }

    /**
     * @param array|bool $cfg
     * @return self
     */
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

    /**
     * @param bool $strip
     * @return self
     */
    public function stripMetadata(bool $strip = true): self
    {
        $this->opts['strip_metadata'] = $strip;

        return $this;
    }

    /**
     * @param bool $rotate
     * @return self
     */
    public function autoRotate(bool $rotate = true): self
    {
        $this->opts['auto_rotate'] = $rotate;

        return $this;
    }

    /**
     * @param string $name
     * @param array $opts
     * @return self
     */
    public function withConversion(string $name, array $opts): self
    {
        $this->conversions[$name] = $this->presets->mergeWithDefaults($opts);

        return $this;
    }

    /**
     * @param string|null $queue
     * @param string|null $connection
     * @return self
     */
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
     * @throws \Moe\ImagePipeline\Exceptions\ImagePipelineException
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
     *
     * @param UploadedFile|string $source
     * @return string
     * @throws \Moe\ImagePipeline\Exceptions\ImagePipelineException
     */
    public function process(UploadedFile|string $source): string
    {
        $sourcePath = $source instanceof UploadedFile ? $source->getRealPath() : $source;
        $opts = $this->presets->mergeWithDefaults($this->opts);

        return $this->processor->process($sourcePath, $opts);
    }

    /**
     * Mengembalikan opts saat ini (debug helper).
     *
     * @return array<string, mixed>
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

    /**
     * Proses sinkron: resize + encode + simpan ke disk.
     *
     * @param string $sourcePath
     * @param string $originalName
     * @param string $directory
     * @param array $opts
     * @return string|array<string, string>
     * @throws \Moe\ImagePipeline\Exceptions\ImagePipelineException
     */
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

    /**
     * Simpan sumber ke temp disk & dispatch job antrian.
     *
     * @param string $sourcePath
     * @param string $originalName
     * @param string $directory
     * @param array $opts
     * @return array<string, mixed>
     * @throws \Moe\ImagePipeline\Exceptions\ImagePipelineException
     */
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

    /**
     * Resolve disk target berdasarkan opsi / config default.
     *
     * @return \Illuminate\Contracts\Filesystem\Filesystem
     */
    protected function resolveDisk()
    {
        $name = $this->disk ?? $this->config->get('moe-image.default_disk');

        return $this->filesystem->disk($name);
    }

    /**
     * Buat instance FilenameGenerator dari config naming.
     *
     * @return FilenameGenerator
     */
    protected function makeNamer(): FilenameGenerator
    {
        return new FilenameGenerator(
            $this->config->get('moe-image.naming.pattern', '{time}_{random}{conv}.{ext}'),
            $this->config->get('moe-image.naming.conversion_separator', '_')
        );
    }
}
