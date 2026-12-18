<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Root Blade view for admin (Inertia) pages.
     *
     * @var string
     */
    protected $rootView = 'admin';

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'isAdmin' => $request->hasSession() && $request->session()->get(EnsureAdmin::SESSION_KEY) === true,
        ];
    }
}
