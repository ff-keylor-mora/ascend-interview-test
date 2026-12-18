<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Public, read-only endpoints. Added in step 7.
Route::get('/ping', fn () => ['ok' => true])->name('api.ping');
