<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\WeeklyShiftFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $weekday 0 = Sunday … 6 = Saturday
 * @property string $opens_at HH:MM
 * @property string $closes_at HH:MM
 * @property string|null $note
 */
class WeeklyShift extends Model
{
    /** @use HasFactory<WeeklyShiftFactory> */
    use HasFactory;

    protected $fillable = ['weekday', 'opens_at', 'closes_at', 'note'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }
}
