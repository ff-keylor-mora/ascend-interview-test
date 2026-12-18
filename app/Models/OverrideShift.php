<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $schedule_override_id
 * @property string $opens_at HH:MM
 * @property string $closes_at HH:MM
 */
class OverrideShift extends Model
{
    protected $fillable = ['opens_at', 'closes_at'];

    /**
     * @return BelongsTo<ScheduleOverride, $this>
     */
    public function override(): BelongsTo
    {
        return $this->belongsTo(ScheduleOverride::class, 'schedule_override_id');
    }
}
