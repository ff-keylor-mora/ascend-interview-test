<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Coordinator login (prototype)
    |--------------------------------------------------------------------------
    | v1 has a single admin account defined in .env — there is no users table.
    | Generate a hash with `make hash-password`.
    */

    'email' => env('ADMIN_EMAIL', ''),

    'password_hash' => env('ADMIN_PASSWORD_HASH', ''),

    /*
    | Failed login attempts allowed per minute, per IP address + email.
    */

    'max_login_attempts' => 5,

];
