<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
