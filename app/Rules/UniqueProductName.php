<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Product;
use App\Support\ProductName;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails when another product has the same name, ignoring case and spaces.
 */
final class UniqueProductName implements ValidationRule
{
    public function __construct(private readonly ?int $ignoreId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $exists = Product::query()
            ->where('normalized_name', ProductName::normalize($value))
            ->when($this->ignoreId !== null, fn ($q) => $q->whereKeyNot($this->ignoreId))
            ->exists();

        if ($exists) {
            $fail('“'.ProductName::display($value).'” is already in the product list.');
        }
    }
}
