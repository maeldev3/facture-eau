<?php

return [
    'default' => env('CACHE_STORE', 'database'),

    'stores' => [
        'array' => ['driver' => 'array', 'serialize' => false],
        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CACHE_CONNECTION'),
            'table' => env('DB_CACHE_TABLE', 'cache'),
            'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
            'lock_table' => env('DB_CACHE_LOCK_TABLE'),
        ],
        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/data'),
        ],
        // Optionnel : si un Redis est disponible (Render Key Value, Upstash...),
        // définir CACHE_STORE=redis dans .env pour des lectures de cache nettement
        // plus rapides que le driver 'database' (utile sous forte charge concurrente,
        // ex. plusieurs agents qui déclenchent des generer-lot en même temps).
        // Le code applicatif (ConfigTaxe::pour, RecapitulatifCache...) fonctionne
        // à l'identique avec les deux drivers, aucun changement de code requis.
        'redis' => [
            'driver' => 'redis',
            'connection' => 'cache',
            'lock_connection' => 'default',
        ],
    ],

    'prefix' => env('CACHE_PREFIX', 'acogema_cache_'),
];
