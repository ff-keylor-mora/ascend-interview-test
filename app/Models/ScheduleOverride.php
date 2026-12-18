<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property CarbonImmutable $date
 * @property bool $is_closed
 * @property string|null $note
 * @property-read Collection<int, OverrideShift> $shifts
 */
class ScheduleOverride extends Model
{
    protected $fillable = ['date', 'is_closed', 'note'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'is_closed' => 'boolean',
        ];
    }

    /**
     * @return HasMany<OverrideShift, $this>
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(OverrideShift::class)->orderBy('opens_at');
    }
}
