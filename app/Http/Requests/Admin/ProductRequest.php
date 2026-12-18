<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Product;
use App\Rules\UniqueProductName;
use App\Support\ProductName;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create or rename a product in the general list.
 */
class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['name' => ProductName::display((string) $this->input('name', ''))]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'name' => [
                'required',
                'string',
                'max:'.ProductName::MAX_LENGTH,
                new UniqueProductName($product instanceof Product ? $product->id : null),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Type a product name.',
            'name.max' => 'Product names can be at most :max characters.',
        ];
    }
}
