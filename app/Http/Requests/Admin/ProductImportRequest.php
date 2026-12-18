<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProductImportRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // 2 MB is thousands of product names.
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt,xlsx'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Choose a spreadsheet file.',
            'file.mimes' => 'Use an Excel (.xlsx) or CSV (.csv) file.',
            'file.max' => 'The file is too large (max 2 MB).',
        ];
    }
}
