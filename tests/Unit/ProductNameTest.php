<?php

declare(strict_types=1);

use App\Support\ProductName;

it('cleans names for display', function (string $input, string $expected): void {
    expect(ProductName::display($input))->toBe($expected);
})->with([
    'trims' => ['  rice  ', 'Rice'],
    'collapses spaces' => ["canned \t  tuna", 'Canned tuna'],
    'capitalizes first letter only' => ['peanut Butter', 'Peanut Butter'],
    'unicode' => ['ñame fresco', 'Ñame fresco'],
    'non-breaking spaces' => ["\u{00A0}beans\u{00A0}", 'Beans'],
    'empty' => ['   ', ''],
]);

it('normalizes names for comparison', function (): void {
    expect(ProductName::normalize('  Canned   TUNA '))->toBe('canned tuna')
        ->and(ProductName::normalize('canned tuna'))->toBe(ProductName::normalize('CANNED  Tuna'));
});
