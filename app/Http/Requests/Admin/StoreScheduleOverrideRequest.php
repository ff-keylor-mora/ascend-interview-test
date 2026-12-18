<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreScheduleOverrideRequest extends FormRequest
{
    use ValidatesShifts;

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $today = CarbonImmutable::now(Setting::timezone())->toDateString();

        return [
            'date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}"],
            'is_closed' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:120'],
            'shifts' => ['exclude_if:is_closed,true', 'required', 'array', 'min:1', 'max:10'],
            'shifts.*.opens_at' => ['exclude_if:is_closed,true', 'required', 'date_format:H:i'],
            'shifts.*.closes_at' => ['exclude_if:is_closed,true', 'required', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->boolean('is_closed')) {
                    $this->checkShifts($validator, (array) $this->input('shifts', []), 'shifts', fn () => 'day');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->shiftMessages('shifts'),
            'date.after_or_equal' => 'Choose today or a future date.',
            'shifts.required' => 'Add at least one shift, or mark the day as closed.',
            'shifts.min' => 'Add at least one shift, or mark the day as closed.',
        ];
    }

    public function overrideDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', (string) $this->validated('date'), Setting::timezone())
            ?: throw new \UnexpectedValueException('Invalid date');
    }

    /**
     * @return list<array{opens_at: string, closes_at: string}>
     */
    public function validatedShifts(): array
    {
        /** @var list<array{opens_at: string, closes_at: string}> */
        return $this->boolean('is_closed') ? [] : array_values((array) $this->validated('shifts', []));
    }
}
