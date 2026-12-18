<?php

declare(strict_types=1);

namespace App\Support;

use Inertia\Inertia;

/**
 * One-time toast messages for the admin, shown by AdminLayout.
 */
final class Toast
{
    public static function success(string $message): void
    {
        self::flash('success', $message);
    }

    public static function info(string $message): void
    {
        self::flash('info', $message);
    }

    public static function error(string $message): void
    {
        self::flash('error', $message);
    }

    private static function flash(string $type, string $message): void
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);
    }
}
