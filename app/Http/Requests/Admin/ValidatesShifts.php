<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Validator;

/**
 * Shared shift checks: closing after opening, and no overlaps within the same day.
 */
trait ValidatesShifts
{
    /**
     * @param  array<int, mixed>  $shifts
     * @param  callable(array<string, mixed>): (int|string)  $groupBy  which day a shift belongs to
     */
    protected function checkShifts(Validator $validator, array $shifts, string $prefix, callable $groupBy): void
    {
        $byDay = [];

        foreach ($shifts as $index => $shift) {
            if (! is_array($shift) || ! $this->isTime($shift['opens_at'] ?? null) || ! $this->isTime($shift['closes_at'] ?? null)) {
                continue; // field rules already report this
            }
            if ($shift['closes_at'] <= $shift['opens_at']) {
                $validator->errors()->add("{$prefix}.{$index}.closes_at", 'Closing time must be after opening time.');

                continue;
            }
            $byDay[(string) $groupBy($shift)][] = ['index' => $index, ...$shift];
        }

        foreach ($byDay as $dayShifts) {
            usort($dayShifts, fn ($a, $b) => strcmp($a['opens_at'], $b['opens_at']));
            for ($i = 1, $n = count($dayShifts); $i < $n; $i++) {
                if ($dayShifts[$i]['opens_at'] < $dayShifts[$i - 1]['closes_at']) {
                    $validator->errors()->add(
                        "{$prefix}.{$dayShifts[$i]['index']}.opens_at",
                        'This shift overlaps another shift on the same day.',
                    );
                }
            }
        }
    }

    private function isTime(mixed $value): bool
    {
        return is_string($value) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) === 1;
    }

    /**
     * @return array<string, string>
     */
    protected function shiftMessages(string $prefix): array
    {
        return [
            "{$prefix}.*.opens_at.required" => 'Enter an opening time.',
            "{$prefix}.*.closes_at.required" => 'Enter a closing time.',
            "{$prefix}.*.opens_at.date_format" => 'Use a time like 09:00.',
            "{$prefix}.*.closes_at.date_format" => 'Use a time like 17:00.',
            "{$prefix}.*.note.max" => 'Notes can be at most :max characters.',
        ];
    }
}
