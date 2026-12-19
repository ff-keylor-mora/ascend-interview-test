<?php

declare(strict_types=1);

use App\Http\Controllers\PublicSnapshotController;
use Illuminate\Support\Facades\Route;

// Public, read-only. Polled every 30 s by the public page.
Route::get('/public/snapshot', PublicSnapshotController::class)
    ->middleware('throttle:120,1')
    ->name('api.public.snapshot');
