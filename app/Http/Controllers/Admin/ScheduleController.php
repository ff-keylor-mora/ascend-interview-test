<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreScheduleOverrideRequest;
use App\Http\Requests\Admin\UpdateWeeklyScheduleRequest;
use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\WeeklyShift;
use App\Services\Schedule\ScheduleDay;
use App\Services\Schedule\ScheduleResolver;
use App\Services\Schedule\ScheduleService;
use App\Support\TimeFormat;
use App\Support\Toast;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    /** Monday first. Values are Carbon dayOfWeek (0 = Sunday). */
    private const WEEK_ORDER = [1, 2, 3, 4, 5, 6, 0];

    public function __construct(
        private readonly ScheduleService $schedule,
        private readonly ScheduleResolver $resolver,
    ) {}

    public function index(): Response
    {
        $tz = Setting::timezone();
        $today = CarbonImmutable::now($tz)->startOfDay();
        $weekly = WeeklyShift::query()->orderBy('opens_at')->get()->groupBy('weekday');

        return Inertia::render('Schedule/Index', [
            'timezone' => $tz,
            'today' => $today->toDateString(),
            'weekly' => array_map(fn (int $weekday) => [
                'weekday' => $weekday,
                'name' => $today->startOfWeek()->addDays(($weekday + 6) % 7)->format('l'),
                'shifts' => $weekly->get($weekday, collect())->map(fn (WeeklyShift $s) => [
                    'opens_at' => $s->opens_at,
                    'closes_at' => $s->closes_at,
                    'note' => $s->note ?? '',
                ])->values(),
            ], self::WEEK_ORDER),
            'overrides' => ScheduleOverride::query()
                ->with('shifts')
                ->where('date', '>=', $today->toDateString())
                ->orderBy('date')
                ->get()
                ->map(fn (ScheduleOverride $o) => [
                    'id' => $o->id,
                    'date' => $o->date->toDateString(),
                    'label' => TimeFormat::shortDate($o->date),
                    'isClosed' => $o->is_closed,
                    'note' => $o->note,
                    'hours' => $o->shifts->map(fn ($s) => TimeFormat::clock($s->opens_at).' – '.TimeFormat::clock($s->closes_at))->values(),
                ]),
            'preview' => array_map(fn (ScheduleDay $day) => [
                'date' => $day->date->toDateString(),
                'label' => TimeFormat::shortDate($day->date),
                'isToday' => $day->date->isSameDay($today),
                'isOverride' => $day->isOverride,
                'hours' => $day->hourLabels(),
                'note' => $day->note,
            ], $this->resolver->week($today)),
        ]);
    }

    public function updateWeekly(UpdateWeeklyScheduleRequest $request): RedirectResponse
    {
        $this->schedule->saveWeekly($request->validatedShifts());

        Toast::success('Weekly schedule saved.');

        return back();
    }

    public function storeOverride(StoreScheduleOverrideRequest $request): RedirectResponse
    {
        $override = $this->schedule->saveOverride(
            $request->overrideDate(),
            $request->boolean('is_closed'),
            $request->string('note')->toString(),
            $request->validatedShifts(),
        );

        Toast::success('Saved special hours for '.TimeFormat::shortDate($override->date).'.');

        return back();
    }

    public function destroyOverride(ScheduleOverride $override): RedirectResponse
    {
        $this->schedule->deleteOverride($override);

        Toast::success('Removed the special hours for '.TimeFormat::shortDate($override->date).'. The weekly schedule applies again.');

        return back();
    }
}
