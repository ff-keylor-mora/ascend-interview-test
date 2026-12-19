<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'pantry_name' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+().\-\s]+$/'],
            'map_url' => ['nullable', 'string', 'max:500', 'url:http,https'],
            'timezone' => ['required', 'string', 'timezone:all'],
            'announcement_enabled' => ['required', 'boolean'],
            'announcement_text' => ['nullable', 'required_if_accepted:announcement_enabled', 'string', 'max:280'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pantry_name.required' => 'Enter the pantry name.',
            'phone.regex' => 'Use only numbers, spaces and + ( ) - .',
            'map_url.url' => 'Paste a full link starting with https://',
            'timezone.timezone' => 'Choose a timezone from the list.',
            'announcement_text.required_if_accepted' => 'Write the announcement, or turn it off.',
        ];
    }

    /**
     * @return array{pantry_name: string, address?: string|null, phone?: string|null, map_url?: string|null, timezone: string, announcement_text?: string|null, announcement_enabled: bool}
     */
    public function settings(): array
    {
        /** @var array{pantry_name: string, address?: string|null, phone?: string|null, map_url?: string|null, timezone: string, announcement_text?: string|null, announcement_enabled: bool|string|int} $data */
        $data = $this->validated();

        return [...$data, 'announcement_enabled' => $this->boolean('announcement_enabled')];
    }
}
