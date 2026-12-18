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

];
