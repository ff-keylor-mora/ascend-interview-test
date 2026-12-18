<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The single place that decides how product names are cleaned and compared.
 *
 * "  canned   tuna " → display "Canned tuna", normalized "canned tuna".
 * Every path that creates or renames a product must use this class.
 */
final class ProductName
{
    public const MAX_LENGTH = 100;

    /** Trim, collapse internal whitespace, capitalize the first letter. */
    public static function display(string $name): string
    {
        $clean = (string) preg_replace('/\s+/u', ' ', $name);
        $clean = (string) preg_replace('/^\s+|\s+$/u', '', $clean);

        if ($clean === '') {
            return '';
        }

        return mb_strtoupper(mb_substr($clean, 0, 1)).mb_substr($clean, 1);
    }

    /** Comparison key: display form, lower-cased. */
    public static function normalize(string $name): string
    {
        return mb_strtolower(self::display($name));
    }
}
