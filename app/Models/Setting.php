<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Key/value settings. Always go through the static helpers.
 *
 * @property int $id
 * @property string $key
 * @property string|null $value
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const CONTENT_VERSION = 'content_version';

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = self::query()->where('key', $key)->value('value');

        return is_string($value) ? $value : $default;
    }

    public static function put(string $key, ?string $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** The pantry's timezone; all schedule logic runs in it. */
    public static function timezone(): string
    {
        $tz = self::get('timezone') ?? (string) config('pantry.timezone');

        return in_array($tz, DateTimeZone::listIdentifiers(), true) ? $tz : 'UTC';
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, string|null>
     */
    public static function many(array $keys): array
    {
        /** @var array<string, string|null> $found */
        $found = self::query()->whereIn('key', $keys)->pluck('value', 'key')->all();

        return array_merge(array_fill_keys($keys, null), $found);
    }

    /**
     * Bumped on every change to public content; drives the public cache and ETag.
     * Uses the query builder on purpose: no model events, no recursion.
     */
    public static function bumpContentVersion(): void
    {
        $now = now();
        $updated = DB::table('settings')
            ->where('key', self::CONTENT_VERSION)
            ->update(['value' => DB::raw('CAST(value AS INTEGER) + 1'), 'updated_at' => $now]);

        if ($updated === 0) {
            DB::table('settings')->insertOrIgnore([
                'key' => self::CONTENT_VERSION, 'value' => '1', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public static function contentVersion(): int
    {
        return (int) self::get(self::CONTENT_VERSION, '0');
    }

    /** When public content last changed (null if never). */
    public static function contentUpdatedAt(): ?CarbonImmutable
    {
        $at = DB::table('settings')->where('key', self::CONTENT_VERSION)->value('updated_at');

        return is_string($at) ? CarbonImmutable::parse($at) : null;
    }
}
