<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use Inertia\Support\SessionKey;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test case binding
|--------------------------------------------------------------------------
| Feature tests boot Laravel and use a fresh in-memory SQLite database.
| Unit tests that touch the database (services) also use the TestCase.
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/**
 * Mark the current test session as a logged-in coordinator.
 */
function actingAsAdmin(): TestCase
{
    /** @var TestCase $test */
    $test = test();

    return $test->withSession([EnsureAdmin::SESSION_KEY => true]);
}

/**
 * Read Inertia flash data (Inertia::flash) from a test response.
 */
function inertiaFlash(TestResponse $response, string $key): mixed
{
    $response->assertSessionHasNoErrors();

    /** @var array<string, mixed> $flash */
    $flash = session()->get(SessionKey::FLASH_DATA, []);

    return Arr::get($flash, $key);
}
