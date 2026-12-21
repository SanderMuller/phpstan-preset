<?php declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'Laravel'),

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', '')),
        ),
    ],
];
