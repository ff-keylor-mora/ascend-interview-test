<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ListItem;
use App\Models\Setting;
use App\Services\Schedule\PantryStatus;
use App\Services\Schedule\ScheduleDay;
use App\Services\Schedule\ScheduleResolver;
use App\Support\PantryList;
use App\Support\TimeFormat;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * The ONE source of public data. The Blade page and /api/public/snapshot both use it,
 * and the API returns the same Blade partials as HTML so markup is never duplicated in JS.
 *
 * Content (lists, week, info) is cached per content_version + date; the open/closed
 * status is computed on every request because it changes with the clock.
 */
final class PublicSnapshot
{
    /** Sections rendered by resources/views/public/partials/{name}.blade.php */
    public const SECTIONS = ['announcement', 'status', 'need', 'dont-need', 'hours', 'info', 'updated'];

    public function __construct(
        private readonly PantryStatus $status,
        private readonly ScheduleResolver $resolver,
        private readonly PantrySettings $settings,
    ) {}

    /**
     * Data for the public view.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $status = $this->status->now();
        $today = $status->moment->startOfDay();
        $version = Setting::contentVersion();

        // The database path is part of the key so two databases (dev / e2e) never share entries.
        $db = substr(sha1((string) config('database.connections.'.config('database.default').'.database')), 0, 8);

        /** @var array<string, mixed> $content */
        $content = Cache::remember(
            "public-snapshot:{$db}:v{$version}:{$today->toDateString()}:{$today->getTimezone()->getName()}",
            now()->addMinutes(10),
            fn () => $this->content($today),
        );

        $todayDay = $status->today;

        return [
            ...$content,
            'status' => [
                'isOpen' => $status->isOpen(),
                'headline' => $status->headline(),
                'detail' => $status->detail(),
                'todayHours' => $todayDay->hourLabels(),
                'todayNote' => $todayDay->note,
            ],
        ];
    }

    /**
     * Fingerprint of everything the page shows. Same data → same ETag → HTTP 304.
     *
     * @param  array<string, mixed>  $data
     */
    public function etag(array $data): string
    {
        return sha1((string) json_encode($data));
    }

    /**
     * Rendered HTML for each section (used by the live-update API).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    public function sections(array $data): array
    {
        $html = [];
        foreach (self::SECTIONS as $section) {
            $html[$section] = view("public.partials.{$section}", $data)->render();
        }

        return $html;
    }

    /**
     * @return array<string, mixed>
     */
    private function content(CarbonImmutable $today): array
    {
        $updatedAt = Setting::contentUpdatedAt()?->setTimezone($today->getTimezone());

        return [
            'info' => $this->settings->get(),
            'announcement' => $this->settings->activeAnnouncement(),
            'need' => $this->names(PantryList::Need),
            'dontNeed' => $this->names(PantryList::DontNeed),
            'week' => array_map(fn (ScheduleDay $day) => [
                'date' => $day->date->toDateString(),
                'label' => TimeFormat::shortDate($day->date),
                'dayName' => match ((int) $today->diffInDays($day->date)) {
                    0 => 'Today',
                    1 => 'Tomorrow',
                    default => $day->date->format('l'),
                },
                'isToday' => $day->date->isSameDay($today),
                'isOverride' => $day->isOverride,
                'hours' => $day->hourLabels(),
                'shiftNotes' => array_values(array_filter(array_map(fn ($s) => $s->note, $day->shifts))),
                'note' => $day->note,
            ], $this->resolver->week($today)),
            'updatedAt' => $updatedAt?->toIso8601String(),
            'updatedLabel' => $updatedAt === null ? null : $updatedAt->format('M j').' at '.TimeFormat::time($updatedAt),
        ];
    }

    /**
     * @return list<string>
     */
    private function names(PantryList $list): array
    {
        return ListItem::query()
            ->onList($list)
            ->active()
            ->byProductName()
            ->select('products.name as product_name')
            ->pluck('product_name')
            ->map(fn ($name) => (string) $name)
            ->values()
            ->all();
    }
}
