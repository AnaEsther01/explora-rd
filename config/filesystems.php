<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            // Normalmente las fotos van en storage/app/public y se ven gracias al enlace
            // public/storage («php artisan storage:link»). En un hosting sin terminal
            // (como InfinityFree) ese enlace no se puede crear: con FOTOS_EN_PUBLIC=true
            // las fotos se guardan directamente en public/storage.
            'root' => env('FOTOS_EN_PUBLIC', false) ? public_path('storage') : storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // ---------- Supabase Storage (solo en Vercel) ----------
        // Usa el «idioma S3». Las llaves se crean en Supabase → Storage → S3 Connection
        // y se guardan en Vercel como SUPABASE_S3_KEY y SUPABASE_S3_SECRET.
        // Cajón PÚBLICO: logos y fotos que todo el mundo ve.
        'supabase' => [
            'driver' => 's3',
            'key' => env('SUPABASE_S3_KEY'),
            'secret' => env('SUPABASE_S3_SECRET'),
            'region' => env('SUPABASE_S3_REGION', 'us-east-1'),
            'bucket' => env('SUPABASE_BUCKET_PUBLICO', 'explorard-publico'),
            'endpoint' => rtrim((string) env('SUPABASE_URL'), '/').'/storage/v1/s3',
            'url' => rtrim((string) env('SUPABASE_URL'), '/').'/storage/v1/object/public/'.env('SUPABASE_BUCKET_PUBLICO', 'explorard-publico'),
            'use_path_style_endpoint' => true,
            'visibility' => 'public',
            'throw' => false,
            'report' => true,
        ],

        // Cajón PRIVADO: comprobantes de pago, tasas de cambio y el reporte (solo el administrador)
        'supabase_privado' => [
            'driver' => 's3',
            'key' => env('SUPABASE_S3_KEY'),
            'secret' => env('SUPABASE_S3_SECRET'),
            'region' => env('SUPABASE_S3_REGION', 'us-east-1'),
            'bucket' => env('SUPABASE_BUCKET_PRIVADO', 'explorard-privado'),
            'endpoint' => rtrim((string) env('SUPABASE_URL'), '/').'/storage/v1/s3',
            'use_path_style_endpoint' => true,
            'visibility' => 'private',
            'throw' => false,
            'report' => true,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
