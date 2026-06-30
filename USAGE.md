# Usage Guide — MOE Laravel Image Pipeline

Dokumentasi lengkap penggunaan paket. Untuk pengenalan singkat, lihat [README.md](./README.md).

## Daftar Isi

1. [Konsep](#konsep)
2. [Konfigurasi](#konfigurasi)
3. [Preset](#preset)
4. [Chainable API](#chainable-api)
5. [Multi-conversion](#multi-conversion)
6. [Watermark](#watermark)
7. [Queue](#queue)
8. [Blade Directive](#blade-directive)
9. [Penamaan File](#penamaan-file)
10. [Contoh per Use-Case](#contoh-per-use-case)
11. [Testing](#testing)

---

## Konsep

Pipeline ini punya 3 lapis abstraksi:

1. **Preset** — template setting yang sering dipakai (`avatar`, `product`, `banner`)
2. **Pipeline** — chain method untuk override / tambah opsi per call
3. **Processor** — mesin internal yang eksekusi resize, watermark, encode

Workflow umum:

```
UploadedFile → preset/chain → processor → encoded binary → disk
```

## Konfigurasi

Setelah publish, file `config/moe-image.php` akan ada di project-mu. Bagian utama:

```php
'default_disk' => env('MOE_IMAGE_DISK', 'public'),

'defaults' => [
    'format'         => 'webp',
    'quality'        => 80,
    'strip_metadata' => true,
    'auto_rotate'    => true,
],
```

`default_disk` adalah disk yang dipakai kalau kamu tidak panggil `->disk()`. Bisa kamu set via `.env`:

```env
MOE_IMAGE_DISK=r2
```

## Preset

Preset didefinisikan di `config/moe-image.php` → key `presets`. Contoh preset bawaan:

```php
'avatar' => [
    'width'   => 512,
    'height'  => 512,
    'fit'     => 'cover',
    'format'  => 'webp',
    'quality' => 85,
    'conversions' => [
        'thumb' => [
            'width' => 64, 'height' => 64,
            'fit' => 'cover', 'format' => 'webp', 'quality' => 80,
        ],
    ],
],
```

Pakai preset:

```php
MoeImage::preset('avatar')->store($file, 'staff/avatars/5');
```

Tambah preset custom kapan saja:

```php
'banner_hero' => [
    'width'   => 1920,
    'height'  => 600,
    'fit'     => 'cover',
    'format'  => 'webp',
    'quality' => 82,
],
```

## Chainable API

Method | Fungsi | Contoh
--- | --- | ---
`preset(string)` | Apply preset | `->preset('avatar')`
`width(int)` | Set lebar | `->width(800)`
`height(int)` | Set tinggi | `->height(600)`
`fit(string)` | Mode resize | `->fit('cover')`
`quality(int)` | 0-100 | `->quality(75)`
`format(string)` | webp/jpg/png/avif | `->format('webp')`
`disk(string)` | Target disk | `->disk('r2')`
`watermark(array)` | Aktifkan watermark | `->watermark(['text' => 'KiosKit'])`
`stripMetadata(bool)` | Hapus EXIF | `->stripMetadata()`
`autoRotate(bool)` | Auto-rotate EXIF | `->autoRotate()`
`withConversion(name, opts)` | Tambah output extra | `->withConversion('mini', [...])`
`onQueue(name, conn)` | Dispatch ke queue | `->onQueue('images')`
`store(file, dir)` | Eksekusi & simpan | `->store($file, 'banners')`
`process(file)` | Eksekusi, return binary | `->process($file)`
`toArray()` | Debug opts saat ini | `->toArray()`

### Mode `fit`

- `cover` — crop ke tengah, fill exact size (untuk avatar, square thumb)
- `contain` — fit dalam box, mungkin ada padding
- `scale-down` — hanya kecilkan kalau lebih besar dari target (tidak akan upscale)
- `stretch` — paksa exact size (distort)

## Multi-conversion

Dua cara menghasilkan multi-output:

**1. Via preset** (definisikan `conversions` di config):

```php
$result = MoeImage::preset('product')->store($file, 'products/abc');
// $result = ['main' => '...', 'thumb' => '...']
```

**2. Via chain**:

```php
$result = MoeImage::width(800)->format('webp')
    ->withConversion('thumb', ['width' => 200, 'height' => 200, 'fit' => 'cover'])
    ->withConversion('og',    ['width' => 1200, 'height' => 630, 'fit' => 'cover'])
    ->store($file, 'posts/123');

// $result = [
//   'main'  => 'posts/123/...',
//   'thumb' => 'posts/123/..._thumb.webp',
//   'og'    => 'posts/123/..._og.webp',
// ]
```

## Watermark

Global default di config:

```php
'watermark' => [
    'enabled'  => false,
    'image'    => null,    // path absolute ke PNG
    'text'     => null,
    'position' => 'bottom-right',
    'opacity'  => 60,
    'margin'   => 16,
],
```

Aktifkan global:

```php
'watermark' => [
    'enabled' => true,
    'image'   => storage_path('app/watermark.png'),
    'position'=> 'bottom-right',
    'opacity' => 70,
],
```

Override per-call:

```php
MoeImage::preset('product')
    ->watermark(['text' => 'KiosKit.id', 'position' => 'bottom-left'])
    ->store($file, 'products/abc');
```

Disable untuk satu call:

```php
MoeImage::preset('avatar')->watermark(false)->store($file, $dir);
```

## Queue

Aktifkan async processing untuk upload besar atau batch:

```php
$ticket = MoeImage::preset('product')
    ->onQueue('images')
    ->store($file, 'products/abc');

// $ticket = [
//   'queued'    => true,
//   'temp_disk' => 'local',
//   'temp_path' => 'moe-image-tmp/...'
// ]
```

File asli disimpan dulu ke disk sementara, lalu `ProcessImageJob` dispatch ke worker. Pastikan worker jalan:

```bash
php artisan queue:work --queue=images
```

## Blade Directive

```blade
<img src="@moeImage($user->avatar)" alt="" />
<img src="@moeImage($user->avatar, 'r2')" alt="" />
```

Resolve ke URL via disk yang dipilih (atau `default_disk` jika tidak disebut).

## Penamaan File

Pattern di config:

```php
'naming' => [
    'pattern' => '{time}_{random}{conv}.{ext}',
    'conversion_separator' => '_',
],
```

Variabel:

- `{time}` — timestamp Unix
- `{random}` — 10 karakter acak
- `{hash}` — md5 dari original filename
- `{original}` — original filename (slugified)
- `{ext}` — extension hasil
- `{conv}` — conversion name (kosong untuk main)

Contoh pattern alternatif:

```php
'pattern' => '{original}-{random}{conv}.{ext}',
// → my-photo-aB3xY9pQ7L.webp
//   my-photo-aB3xY9pQ7L_thumb.webp
```

## Contoh per Use-Case

### Avatar staff (KiosKit pattern)

```php
public function saveAvatar()
{
    $this->validate(['avatar_upload' => 'required|image|max:5120']);

    $user = Auth::user();

    if ($user->avatar) {
        Storage::disk('r2')->delete($user->avatar);
    }

    $result = MoeImage::preset('avatar')
        ->disk('r2')
        ->store($this->avatar_upload, "staff/avatars/{$user->id}");

    $user->update([
        'avatar'       => $result['main'],
        'avatar_thumb' => $result['thumb'] ?? null,
    ]);
}
```

### Product image (dengan watermark)

```php
public function storeImage(UploadedFile $file, string $productHash)
{
    return MoeImage::preset('product')
        ->watermark(true)  // pakai global watermark
        ->disk('r2')
        ->store($file, "products/{$productHash}");
}
```

### Banner CMS (queue, async)

```php
MoeImage::preset('banner')
    ->onQueue('images')
    ->disk('r2')
    ->store($request->file('banner'), "banners/{$slug}");
```

### Galeri portfolio (multiple sizes sekaligus)

```php
$result = MoeImage::width(1600)
    ->fit('scale-down')
    ->format('webp')
    ->withConversion('medium', ['width' => 800, 'fit' => 'scale-down'])
    ->withConversion('thumb',  ['width' => 320, 'height' => 320, 'fit' => 'cover'])
    ->disk('r2')
    ->store($file, "portfolio/{$project->id}");

$project->images()->create([
    'large'  => $result['main'],
    'medium' => $result['medium'],
    'thumb'  => $result['thumb'],
]);
```

### Migrasi dari kode lama

Sebelum:

```php
$image = Image::decodePath($file->getRealPath());
$image->cover(512, 512);
$encoded = $image->encode(new WebpEncoder(quality: 85))->toString();
$filename = "staff/avatars/{$user->id}/" . time() . '_' . Str::random(10) . '.webp';
Storage::disk('r2')->put($filename, $encoded);
```

Sesudah:

```php
$filename = MoeImage::preset('avatar')
    ->disk('r2')
    ->store($file, "staff/avatars/{$user->id}");
```

## Testing

Saat menulis test untuk fitur upload di project-mu:

```php
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

public function test_avatar_upload()
{
    Storage::fake('r2');

    $file = UploadedFile::fake()->image('photo.jpg', 1000, 800);

    Livewire::actingAs($user)
        ->test(AccountSettings::class)
        ->set('avatar_upload', $file)
        ->call('saveAvatar')
        ->assertHasNoErrors();

    // File hasil pasti ada di r2 disk
    $this->assertNotNull($user->fresh()->avatar);
    Storage::disk('r2')->assertExists($user->fresh()->avatar);
}
```

`MoeImage` bekerja transparan dengan `Storage::fake()` karena ia pakai `Storage::disk()` di belakang layar.

