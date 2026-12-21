<?php declare(strict_types=1);

return [
    'default' => env('DB_CONNECTION', 'sqlite'),

    'connections' => [
        'pgsql' => [
            'driver' => 'pgsql',
            'options' => array_filter([
                'sslmode' => env('DB_SSLMODE'),
            ]),
        ],
    ],
];
