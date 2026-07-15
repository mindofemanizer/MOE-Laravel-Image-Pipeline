<?php

declare(strict_types=1);

namespace MOE\ImagePipeline\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use MOE\ImagePipeline\Support\FilenameGenerator;
use MOE\ImagePipeline\Support\ImageProcessor;

class ProcessImageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    /**
     * @param  array{
     *   temp_disk: string,
     *   temp_path: string,
     *   target_disk: string,
     *   directory: string,
     *   original: string,
     *   opts: array,
     *   conversions: array<string,array>
     * }  $payload
     */
    public function __construct(public array $payload): void
    {
    }

    public function handle(ImageProcessor $processor): void
    {
        if (! isset($this->payload['temp_disk'], $this->payload['temp_path'])) {
            Log::error('ProcessImageJob: missing temp_disk or temp_path in payload');
            return;
        }

        $tempDisk = Storage::disk($this->payload['temp_disk']);
        $tempPath = $this->payload['temp_path'];

        try {
            $contents = $tempDisk->get($tempPath);
        } catch (\Throwable $e) {
            Log::warning('ProcessImageJob: temp file not found or unreadable', [
                'temp_disk' => $this->payload['temp_disk'],
                'temp_path' => $tempPath,
                'error'     => $e->getMessage(),
            ]);
            throw $e;
        }

        // Salin ke file lokal sementara supaya bisa di-decode by path
        $tmpLocal = tempnam(sys_get_temp_dir(), 'moe-img-');
        file_put_contents($tmpLocal, $contents);

        try {
            $target = Storage::disk($this->payload['target_disk']);
            $directory = rtrim($this->payload['directory'], '/');
            $namer = new FilenameGenerator(
                config('moe-image.naming.pattern', '{time}_{random}{conv}.{ext}'),
                config('moe-image.naming.conversion_separator', '_')
            );

            // Main
            $mainOpts = $this->payload['opts'];
            $mainBinary = $processor->process($tmpLocal, $mainOpts);
            $mainExt = ImageProcessor::extensionFor($mainOpts['format'] ?? 'webp');
            $mainName = $namer->make($mainExt, $this->payload['original']);
            $target->put($directory ? $directory . '/' . $mainName : $mainName, $mainBinary);

            // Conversions
            foreach (($this->payload['conversions'] ?? []) as $name => $opts) {
                $bin = $processor->process($tmpLocal, $opts);
                $ext = ImageProcessor::extensionFor($opts['format'] ?? 'webp');
                $fn  = $namer->make($ext, $this->payload['original'], $name);
                $target->put($directory ? $directory . '/' . $fn : $fn, $bin);
            }
        } finally {
            @unlink($tmpLocal);
            $tempDisk->delete($tempPath);
        }
    }
}
