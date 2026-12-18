<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The two public lists. A product can be on at most one of them.
 */
enum PantryList: string
{
    case Need = 'need';
    case DontNeed = 'dont_need';

    public function label(): string
    {
        return match ($this) {
            self::Need => 'What we need',
            self::DontNeed => 'What we don’t need',
        };
    }

    public function other(): self
    {
        return match ($this) {
            self::Need => self::DontNeed,
            self::DontNeed => self::Need,
        };
    }

    /** Admin page URL. */
    public function adminPath(): string
    {
        return match ($this) {
            self::Need => '/admin/needs',
            self::DontNeed => '/admin/dont-need',
        };
    }
}
