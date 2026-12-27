<?php

return [

    'default' => env('FILESYSTEM_DRIVER', env('FILESYSTEM_DISK', 'local')),

    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
        ],

        'screenshots' => [
            'driver' => 'local',
            'root' => storage_path('app/public/screenshots'),
            'url' => env('APP_URL').'/storage/screenshots',
            'visibility' => 'public',
        ],
    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
