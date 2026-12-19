<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    config([
        'admin.email' => 'coordinator@pantry.test',
        'admin.password_hash' => Hash::make('correct-horse-battery'),
    ]);
    RateLimiter::clear('admin-login|coordinator@pantry.test|127.0.0.1');
});

describe('login page', function (): void {
    it('shows the login form', function (): void {
        $this->get('/admin/login')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Auth/Login'));
    });

    it('redirects a logged-in coordinator to the dashboard', function (): void {
        actingAsAdmin()->get('/admin/login')->assertRedirect('/admin');
    });
});

describe('protected routes', function (): void {
    it('redirects guests to the login page', function (): void {
        $this->get('/admin')->assertRedirect('/admin/login');
    });

    it('lets the coordinator in', function (): void {
        actingAsAdmin()->get('/admin')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Dashboard')->where('isAdmin', true));
    });
});

describe('logging in', function (): void {
    it('accepts the credentials from .env', function (): void {
        $this->post('/admin/login', ['email' => 'coordinator@pantry.test', 'password' => 'correct-horse-battery'])
            ->assertRedirect('/admin')
            ->assertSessionHas(EnsureAdmin::SESSION_KEY, true);
    });

    it('ignores email case and surrounding spaces', function (): void {
        $this->post('/admin/login', ['email' => '  Coordinator@Pantry.test ', 'password' => 'correct-horse-battery'])
            ->assertRedirect('/admin');
    });

    it('rejects a wrong password', function (): void {
        $this->post('/admin/login', ['email' => 'coordinator@pantry.test', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'These credentials do not match our records.'])
            ->assertSessionMissing(EnsureAdmin::SESSION_KEY);
    });

    it('rejects a wrong email', function (): void {
        $this->post('/admin/login', ['email' => 'someone@else.test', 'password' => 'correct-horse-battery'])
            ->assertSessionHasErrors('email');
    });

    it('validates required fields', function (): void {
        $this->post('/admin/login', [])->assertSessionHasErrors(['email', 'password']);
    });

    it('locks out after 5 failed attempts', function (): void {
        foreach (range(1, 5) as $_) {
            $this->post('/admin/login', ['email' => 'coordinator@pantry.test', 'password' => 'wrong']);
        }

        $this->post('/admin/login', ['email' => 'coordinator@pantry.test', 'password' => 'correct-horse-battery'])
            ->assertSessionHasErrors('email')
            ->assertSessionMissing(EnsureAdmin::SESSION_KEY);

        expect(session('errors')->first('email'))->toMatch('/^Too many login attempts\. Please try again in \d+ seconds\.$/');
    });

    it('explains when the admin account is not configured', function (): void {
        config(['admin.password_hash' => '']);

        $this->post('/admin/login', ['email' => 'coordinator@pantry.test', 'password' => 'anything'])
            ->assertSessionHasErrors('email');
    });
});

it('logs out', function (): void {
    actingAsAdmin()->post('/admin/logout')
        ->assertRedirect('/admin/login')
        ->assertSessionMissing(EnsureAdmin::SESSION_KEY);

    $this->get('/admin')->assertRedirect('/admin/login');
});

it('prints a usable hash for the .env file', function (): void {
    $this->artisan('admin:hash-password', ['password' => 'a-long-enough-password'])
        ->expectsOutputToContain("ADMIN_PASSWORD_HASH='\$2y\$")
        ->assertSuccessful();
});

it('refuses short passwords when hashing', function (): void {
    $this->artisan('admin:hash-password', ['password' => 'short'])->assertFailed();
});
