<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Check the credentials against the .env admin account.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $expectedEmail = (string) config('admin.email');
        $expectedHash = (string) config('admin.password_hash');

        if ($expectedEmail === '' || $expectedHash === '') {
            throw ValidationException::withMessages([
                'email' => 'The admin account is not configured. Set ADMIN_EMAIL and ADMIN_PASSWORD_HASH in .env.',
            ]);
        }

        // Always run Hash::check so response time doesn't reveal whether the email matched.
        $passwordOk = Hash::check($this->string('password')->toString(), $expectedHash);
        $emailOk = hash_equals(Str::lower($expectedEmail), Str::lower($this->string('email')->trim()->toString()));

        if (! $passwordOk || ! $emailOk) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), (int) config('admin.max_login_attempts'))) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
        ]);
    }

    private function throttleKey(): string
    {
        return 'admin-login|'.Str::lower($this->string('email')->toString()).'|'.$this->ip();
    }
}
