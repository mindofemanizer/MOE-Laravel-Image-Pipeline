<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Storage Disk
    |--------------------------------------------------------------------------
    |
    | Disk yang digunakan saat memanggil ->store() tanpa parameter disk.
    | Bisa di-override per-call dengan ->disk('r2').
    |
    */
    'default_disk' => env('MOE_IMAGE_DISK', config('filesystems.default', 'public')),

    /*
    |--------------------------------------------------------------------------
    | Default Image Settings
    |--------------------------------------------------------------------------
    */
    'defaults' => [
        'format'         => 'webp',   // webp | jpg | jpeg | png | avif
        'quality'        => 80,       // 0-100
        'strip_metadata' => true,     // hapus EXIF/GPS dll
        'auto_rotate'    => true,     // auto-rotate sesuai EXIF orientation
    ],

    /*
    |--------------------------------------------------------------------------
    | Presets
    |--------------------------------------------------------------------------
    |
    | Preset adalah template setting yang bisa diakses dengan:
    |   MoeImage::preset('avatar')->store($file, $dir);
    |
    | Field yang didukung:
    |  - width / height      : int (px)
    |  - fit                 : 'cover' | 'contain' | 'scale-down' | 'stretch'
    |  - format              : override default format
    |  - quality             : override default quality
    |  - watermark           : array (lihat section watermark) atau null
    |  - conversions         : array sub-preset (mis. thumb) → multi-output
    |
    */
    'presets' => [

        'avatar' => [
            'width'   => 512,
            'height'  => 512,
            'fit'     => 'cover',
            'format'  => 'webp',
            'quality' => 85,
            'conversions' => [
                'thumb' => [
                    'width'   => 64,
                    'height'  => 64,
                    'fit'     => 'cover',
                    'format'  => 'webp',
                    'quality' => 80,
                ],
            ],
        ],

        'product' => [
            'width'   => 800,
            'fit'     => 'scale-down',
            'format'  => 'webp',
            'quality' => 80,
            'conversions' => [
                'thumb' => [
                    'width'   => 200,
                    'height'  => 200,
                    'fit'     => 'cover',
                    'format'  => 'webp',
                    'quality' => 78,
                ],
            ],
        ],

        'banner' => [
            'width'   => 1600,
            'fit'     => 'scale-down',
            'format'  => 'webp',
            'quality' => 78,
        ],

        'document' => [
            'width'   => 2400,
            'fit'     => 'scale-down',
            'format'  => 'jpg',
            'quality' => 88,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Watermark
    |--------------------------------------------------------------------------
    |
    | Watermark global default. Bisa di-override per-preset.
    |
    |  - enabled  : aktif/nonaktif
    |  - image    : absolute path ke file watermark (PNG dengan transparency)
    |  - text     : alternatif kalau tidak pakai image
    |  - position : top-left | top | top-right | left | center | right
    |               | bottom-left | bottom | bottom-right
    |  - opacity  : 0-100
    |  - margin   : int (px)
    |
    */
    'watermark' => [
        'enabled'  => false,
        'image'    => null,
        'text'     => null,
        'position' => 'bottom-right',
        'opacity'  => 60,
        'margin'   => 16,
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Settings
    |--------------------------------------------------------------------------
    |
    | Saat menggunakan ->queue() atau ->onQueue(), job akan di-dispatch ke
    | queue Laravel. File asli di-simpan dulu ke disk sementara, lalu
    | diproses background.
    |
    */
    'queue' => [
        'connection'  => env('MOE_IMAGE_QUEUE_CONNECTION', null), // null = default
        'queue'       => env('MOE_IMAGE_QUEUE', 'default'),
        'temp_disk'   => env('MOE_IMAGE_TEMP_DISK', 'local'),
        'temp_prefix' => 'moe-image-tmp/',
    ],

    /*
    |--------------------------------------------------------------------------
    | Naming
    |--------------------------------------------------------------------------
    |
    | Pola penamaan file output. Variabel yang tersedia:
    |   {time}      — timestamp Unix
    |   {random}    — string acak 10 karakter
    |   {hash}      — md5 dari original filename
    |   {original}  — nama original (slugified, tanpa extension)
    |   {ext}       — extension hasil (webp/jpg/dll)
    |   {conv}      — nama conversion (untuk multi-conversion); kosong untuk main
    |
    */
    'naming' => [
        'pattern' => '{time}_{random}{conv}.{ext}',
        'conversion_separator' => '_',
    ],

];
