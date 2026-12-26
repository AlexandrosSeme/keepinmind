<?php

return [
    'umami_key' => env('UMAMI_API_KEY'),
    'website' => env('UMAMI_WEBSITE_ID', '047b8f53-af39-4840-9a98-62180935e6f6'),
    'region' => env('UMAMI_REGION'),
    'hosts' => ['colosseum.melos.gr', 'melos.gr', 'www.melos.gr'],
    'operators' => array_filter(array_map('trim', explode(',', env('ANALYTICS_OPERATOR_IDS', '')))),
    'timezone' => env('ANALYTICS_TIMEZONE', 'Europe/Athens'),
];
