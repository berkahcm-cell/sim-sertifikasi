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
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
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

        /*
        |--------------------------------------------------------------------------
        | Backup storage disks (Sprint 23A)
        |--------------------------------------------------------------------------
        |
        | Local backup storage is intentionally outside public/. External and
        | object storage use Laravel's S3-compatible filesystem adapter when
        | credentials and endpoint are provided via environment variables.
        |
        */

        'backups' => [
            'driver' => 'local',
            'root' => env('BACKUP_LOCAL_ROOT', storage_path('app/backups')),
            'visibility' => 'private',
            'throw' => true,
            'report' => false,
        ],

        'backup_external' => [
            'driver' => env('BACKUP_EXTERNAL_DRIVER', 's3'),
            'key' => env('BACKUP_EXTERNAL_KEY', env('AWS_ACCESS_KEY_ID')),
            'secret' => env('BACKUP_EXTERNAL_SECRET', env('AWS_SECRET_ACCESS_KEY')),
            'region' => env('BACKUP_EXTERNAL_REGION', env('AWS_DEFAULT_REGION', 'us-east-1')),
            'bucket' => env('BACKUP_EXTERNAL_BUCKET'),
            'url' => env('BACKUP_EXTERNAL_URL'),
            'endpoint' => env('BACKUP_EXTERNAL_ENDPOINT', env('AWS_ENDPOINT')),
            'use_path_style_endpoint' => filter_var(env('BACKUP_EXTERNAL_USE_PATH_STYLE', true), FILTER_VALIDATE_BOOLEAN),
            'throw' => true,
            'report' => false,
        ],

        'backup_object' => [
            'driver' => env('BACKUP_OBJECT_DRIVER', 's3'),
            'key' => env('BACKUP_OBJECT_KEY', env('AWS_ACCESS_KEY_ID')),
            'secret' => env('BACKUP_OBJECT_SECRET', env('AWS_SECRET_ACCESS_KEY')),
            'region' => env('BACKUP_OBJECT_REGION', env('AWS_DEFAULT_REGION', 'us-east-1')),
            'bucket' => env('BACKUP_OBJECT_BUCKET'),
            'url' => env('BACKUP_OBJECT_URL'),
            'endpoint' => env('BACKUP_OBJECT_ENDPOINT'),
            'use_path_style_endpoint' => filter_var(env('BACKUP_OBJECT_USE_PATH_STYLE', true), FILTER_VALIDATE_BOOLEAN),
            'throw' => true,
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
