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
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        /*
         * All uploaded images, documents and files live directly under public/uploads,
         * so they work on hosts without symlink support (no `storage:link` needed).
         * Deal documents (uploads/transaction-documents) are blocked from direct web
         * access by an .htaccess file and are only served through the permission-checked
         * download route.
         *
         * On hosts whose web root is not this project's public/ folder (e.g. cPanel's
         * public_html), set UPLOADS_PATH to the uploads folder inside the web root, as an
         * absolute path or relative to the project folder (e.g. ../public_html/uploads).
         * UPLOADS_URL overrides the public address of that folder (default: <site>/uploads).
         */
        'uploads' => [
            'driver' => 'local',
            'root' => ($uploads = env('UPLOADS_PATH'))
                ? (preg_match('#^([a-zA-Z]:)?[\\\\/]#', $uploads) ? $uploads : base_path($uploads))
                : public_path('uploads'),
            'url' => env('UPLOADS_URL'), // empty: worked out from the document root (see upload_url())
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
