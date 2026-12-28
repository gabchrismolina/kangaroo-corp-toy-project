<?php

return [

    /*
    | How customer search runs: "like" is the original query. The others are the
    | approaches from the search performance report, and each needs its index
    | built first with `php artisan search:prepare`:
    | "combined" (1), "fulltext" (2) or "meilisearch" (3).
    */
    'driver' => env('CUSTOMER_SEARCH_DRIVER', 'like'),

];
