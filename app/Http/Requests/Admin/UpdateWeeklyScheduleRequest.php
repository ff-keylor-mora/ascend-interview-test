<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateWeeklyScheduleRequest extends FormRequest
{
    use ValidatesShifts;

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'shifts' => ['present', 'array', 'max:70'],
            'shifts.*.weekday' => ['required', 'integer', 'between:0,6'],
            'shifts.*.opens_at' => ['required', 'date_format:H:i'],
            'shifts.*.closes_at' => ['required', 'date_format:H:i'],
            'shifts.*.note' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->checkShifts(
                $validator,
                (array) $this->input('shifts', []),
                'shifts',
                fn (array $shift) => (int) ($shift['weekday'] ?? -1),
            ),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->shiftMessages('shifts');
    }

    /**
     * @return list<array{weekday: int, opens_at: string, closes_at: string, note?: string|null}>
     */
    public function validatedShifts(): array
    {
        /** @var list<array{weekday: int|string, opens_at: string, closes_at: string, note?: string|null}> $shifts */
        $shifts = $this->validated('shifts');

        return array_map(fn (array $s) => [...$s, 'weekday' => (int) $s['weekday']], $shifts);
    }
}
