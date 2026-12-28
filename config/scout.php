<?php

// Only Approach 3 uses Scout. The null driver keeps it idle everywhere else.
return [

    'driver' => env('SCOUT_DRIVER'),

    'chunk' => [
        'searchable' => 5000,
        'unsearchable' => 5000,
    ],

    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://localhost:7700'),
        'key' => env('MEILISEARCH_KEY'),
        'index-settings' => [
            'customers' => [
                'searchableAttributes' => ['name', 'email', 'phone', 'phone_digits', 'company'],
                'sortableAttributes' => ['created_at', 'id'],
                // A near-miss phone number is a different customer, not a typo.
                'typoTolerance' => ['disableOnAttributes' => ['phone', 'phone_digits']],
                // The default of 1,000 would cut off result totals and later pages.
                'pagination' => ['maxTotalHits' => 5000000],
            ],
        ],
    ],

];
