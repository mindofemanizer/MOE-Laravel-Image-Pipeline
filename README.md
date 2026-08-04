# MOE Laravel Image Pipeline

Pipeline kompresi & transformasi gambar untuk Laravel â€” preset-driven, queue-aware, multi-conversion. Dibuat oleh **MOE (MindOfEmanizer)**.

> Berhenti menulis ulang kode upload-resize-encode-watermark di setiap project Laravel. Gunakan ini.

## Fitur

- **Preset-driven**: definisikan `avatar`, `product`, `banner`, dst di config sekali, panggil di mana-mana
- **Chainable API**: `MoeImage::preset('avatar')->disk('r2')->store($file, $dir)`
- **Multi-conversion**: hasilkan main + thumb (atau lebih) dari satu upload
- **Queue support**: `->onQueue()` untuk dispatch ke background worker
- **Watermark**: image / text watermark dengan posisi & opacity
- **Format apa saja**: WebP, JPG, PNG, AVIF
- **Disk apa saja**: local, S3, R2, MinIO, dll (pakai Laravel filesystem)
- **Blade directive**: `@moeImage($path)` resolve ke URL otomatis

## Instalasi

### Sebagai paket private (via VCS)

Di `composer.json` project Laravel-mu:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/mindofemanizer/MOE-Laravel-Image-Pipeline.git"
        }
    ],
    "require": {
        "moe/laravel-image-pipeline": "^1.0"
    }
}
```

Lalu:

```bash
composer require moe/laravel-image-pipeline:dev-main
```

Authentication ke private repo via `~/.composer/auth.json`:

```json
{
    "github-oauth": {
        "github.com": "ghp_xxxxxxxxxxxxxxxxxxxx"
    }
}
```

### Publish config

```bash
php artisan vendor:publish --tag=moe-image-config
```

## Quick Start

```php
use Moe\ImagePipeline\Facades\MoeImage;

// Pakai preset
$path = MoeImage::preset('avatar')
    ->disk('r2')
    ->store($request->file('photo'), "staff/avatars/{$user->id}");

// Hasil: 'staff/avatars/5/1735574400_aB3xY9pQ7L.webp'
```

```php
// Multi-conversion (avatar preset punya conversion 'thumb')
$result = MoeImage::preset('avatar')
    ->store($file, "users/{$user->id}");

// $result = [
//   'main'  => 'users/5/1735574400_aB3xY9pQ7L.webp',
//   'thumb' => 'users/5/1735574400_aB3xY9pQ7L_thumb.webp',
// ]
$user->update([
    'avatar'       => $result['main'],
    'avatar_thumb' => $result['thumb'],
]);
```

```php
// Ad-hoc, tanpa preset
MoeImage::width(800)
    ->fit('scale-down')
    ->quality(75)
    ->format('webp')
    ->disk('r2')
    ->store($file, 'banners');
```

```blade
{{-- Blade directive untuk URL --}}
<img src="@moeImage($user->avatar, 'r2')" alt="Avatar" />
```

## Dokumentasi lengkap

Lihat [USAGE.md](./USAGE.md) untuk semua method, preset config, watermark, queue, dan contoh per use-case.

## Requirements

- PHP 8.2+
- Laravel 11 / 12 / 13
- ext-gd atau ext-imagick (untuk Intervention Image)

## License

MIT Â© MindOfEmanizer
