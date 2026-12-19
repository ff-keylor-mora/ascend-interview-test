<?php

declare(strict_types=1);

return [

    /*
    | Defaults used until the coordinator saves her own values in Settings.
    */

    'timezone' => env('PANTRY_TIMEZONE', 'America/New_York'),

    'name' => env('APP_NAME', 'Food Pantry'),

    /*
    | How many days ahead the public page looks for the next opening.
    */

    'next_opening_lookahead_days' => 21,

    /*
    | How often the public page checks for changes. E2E tests use a short interval.
    */

    'poll_seconds' => (int) env('PANTRY_POLL_SECONDS', 30),

    /*
    | Ignore public/hot (Vite dev server) and always use built assets.
    | Set by the e2e container so it can run while `make up` is running.
    */

    'ignore_vite_hot' => (bool) env('PANTRY_IGNORE_VITE_HOT', false),

];
