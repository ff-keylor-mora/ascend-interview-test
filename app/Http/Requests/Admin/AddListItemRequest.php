<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Support\ProductName;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Add an existing product (product_id) or a typed name (name) to a list.
 */
class AddListItemRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => ProductName::display((string) $this->input('name'))]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'name' => ['required_without:product_id', 'nullable', 'string', 'max:'.ProductName::MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required_without' => 'Type a product name.',
            'name.max' => 'Product names can be at most :max characters.',
            'product_id.exists' => 'That product no longer exists. Refresh the page.',
        ];
    }
}
