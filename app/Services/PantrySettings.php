<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Pantry info and announcement shown on the public page.
 *
 * @phpstan-type PantryInfo array{name: string, address: string|null, phone: string|null, mapUrl: string|null, timezone: string, announcementText: string|null, announcementEnabled: bool}
 */
final class PantrySettings
{
    private const KEYS = ['pantry_name', 'address', 'phone', 'map_url', 'announcement_text', 'announcement_enabled'];

    /**
     * @return PantryInfo
     */
    public function get(): array
    {
        $values = Setting::many(self::KEYS);

        return [
            'name' => $values['pantry_name'] ?? (string) config('pantry.name'),
            'address' => $values['address'],
            'phone' => $values['phone'],
            'mapUrl' => $values['map_url'],
            'timezone' => Setting::timezone(),
            'announcementText' => $values['announcement_text'],
            'announcementEnabled' => $values['announcement_enabled'] === '1',
        ];
    }

    /** The announcement to show publicly, or null. */
    public function activeAnnouncement(): ?string
    {
        $info = $this->get();
        $text = trim((string) $info['announcementText']);

        return $info['announcementEnabled'] && $text !== '' ? $text : null;
    }

    /**
     * @param  array{pantry_name: string, address?: string|null, phone?: string|null, map_url?: string|null, timezone: string, announcement_text?: string|null, announcement_enabled: bool}  $data
     */
    public function save(array $data): void
    {
        DB::transaction(function () use ($data): void {
            foreach (['pantry_name', 'address', 'phone', 'map_url', 'timezone', 'announcement_text'] as $key) {
                $value = trim((string) ($data[$key] ?? ''));
                Setting::put($key, $value === '' ? null : $value);
            }
            Setting::put('announcement_enabled', $data['announcement_enabled'] ? '1' : '0');
        });
    }
}
