<?php

declare(strict_types=1);

namespace Moe\ImagePipeline\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\AvifEncoder;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Image;
use Intervention\Image\Laravel\Facades\Image as ImageFacade;
use Moe\ImagePipeline\Exceptions\ImagePipelineException;

/**
 * Image processor — eksekusi resize, watermark, encode.
 *
 * Class ini sengaja "dumb": ia tidak tahu konsep preset/conversion/disk.
 * Hanya mengubah byte image input → byte image output, sesuai opsi.
 */
class ImageProcessor
{
    /**
     * @param string $sourcePath
     * @param array $opts options dari pipeline (width, height, fit, format, quality, watermark, ...)
     * @return string
     * @throws \Moe\ImagePipeline\Exceptions\ImagePipelineException
     */
    public function process(string $sourcePath, array $opts): string
    {
        $image = ImageFacade::decodePath($sourcePath);

        if (! empty($opts['auto_rotate'])) {
            $image->orient();
        }

        // 1. Resize sesuai fit
        $this->applyFit($image, $opts);

        // 4. Watermark
        if (! empty($opts['watermark']['enabled'])) {
            $this->applyWatermark($image, $opts['watermark']);
        }

        // 5. Encode
        return $this->encode($image, $opts);
    }

    /**
     * @param UploadedFile $file
     * @param array $opts
     * @return string
     * @throws \Moe\ImagePipeline\Exceptions\ImagePipelineException
     */
    public function processUploadedFile(UploadedFile $file, array $opts): string
    {
        return $this->process($file->getRealPath(), $opts);
    }

    /**
     * @param Image $image
     * @param array $opts
     * @return void
     */
    private function applyFit(Image $image, array $opts): void
    {
        $w   = $opts['width']  ?? null;
        $h   = $opts['height'] ?? null;
        $fit = $opts['fit']    ?? 'scale-down';

        if (! $w && ! $h) {

            return;
        }

        switch ($fit) {
            case 'cover':
                $image->cover($w ?? $h, $h ?? $w);
                break;

            case 'contain':
                $image->contain($w ?? $h, $h ?? $w);
                break;

            case 'stretch':
                $image->resize($w ?? $image->width(), $h ?? $image->height());
                break;

            case 'scale-down':
            default:
                if ($w && $h) {
                    $image->scaleDown($w, $h);
                } elseif ($w) {
                    $image->scaleDown(width: $w);
                } else {
                    $image->scaleDown(height: $h);
                }
                break;
        }
    }

    /**
     * @param Image $image
     * @param array $wm
     * @return void
     */
    private function applyWatermark(Image $image, array $wm): void
    {
        // Image watermark
        if (! empty($wm['image']) && is_file($wm['image'])) {
            $image->place(
                $wm['image'],
                $wm['position'] ?? 'bottom-right',
                $wm['margin']   ?? 16,
                $wm['margin']   ?? 16,
                $wm['opacity']  ?? 60
            );

            return;
        }

        // Text watermark (sederhana, font default)
        if (! empty($wm['text'])) {
            $image->text(
                $wm['text'],
                $this->textX($image, $wm),
                $this->textY($image, $wm),
                function ($font) use ($wm) {
                    $font->size($wm['font_size'] ?? 24);
                    $font->color($wm['color'] ?? 'ffffff');
                    $font->align($wm['align'] ?? 'right');
                    $font->valign($wm['valign'] ?? 'bottom');
                }
            );
        }
    }

    /**
     * @param Image $image
     * @param array $wm
     * @return int
     */
    private function textX(Image $image, array $wm): int
    {
        $pos    = $wm['position'] ?? 'bottom-right';
        $margin = $wm['margin']   ?? 16;
        $w      = $image->width();

        if (Str::contains($pos, 'right')) return $w - $margin;
        if (Str::contains($pos, 'left'))  return $margin;

        return (int) ($w / 2);
    }

    /**
     * @param Image $image
     * @param array $wm
     * @return int
     */
    private function textY(Image $image, array $wm): int
    {
        $pos    = $wm['position'] ?? 'bottom-right';
        $margin = $wm['margin']   ?? 16;
        $h      = $image->height();

        if (Str::contains($pos, 'bottom')) return $h - $margin;
        if (Str::contains($pos, 'top'))    return $margin;

        return (int) ($h / 2);
    }

    /**
     * @param Image $image
     * @param array $opts
     * @return string
     * @throws \Moe\ImagePipeline\Exceptions\ImagePipelineException
     */
    private function encode(Image $image, array $opts): string
    {
        $format  = strtolower($opts['format']  ?? 'webp');
        $quality = (int) ($opts['quality'] ?? 80);
        $quality = max(0, min(100, $quality));
        $strip   = ! empty($opts['strip_metadata']);

        $encoder = match ($format) {
            'webp'        => new WebpEncoder(quality: $quality, strip: $strip),
            'jpg', 'jpeg' => new JpegEncoder(quality: $quality, strip: $strip),
            'png'         => new PngEncoder(),
            'avif'        => new AvifEncoder(quality: $quality, strip: $strip),
            default       => throw ImagePipelineException::invalidFormat($format),
        };

        return (string) $image->encode($encoder);
    }

    /**
     * @param string $format
     * @return string
     */
    public static function extensionFor(string $format): string
    {
        return match (strtolower($format)) {
            'jpeg' => 'jpg',
            default => strtolower($format),
        };
    }
}
