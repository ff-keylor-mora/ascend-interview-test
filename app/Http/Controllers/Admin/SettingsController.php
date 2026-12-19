<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Services\PantrySettings;
use App\Support\Toast;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(private readonly PantrySettings $settings) {}

    public function edit(): Response
    {
        $info = $this->settings->get();

        return Inertia::render('Settings/Edit', [
            'settings' => [
                'pantry_name' => $info['name'],
                'address' => $info['address'] ?? '',
                'phone' => $info['phone'] ?? '',
                'map_url' => $info['mapUrl'] ?? '',
                'timezone' => $info['timezone'],
                'announcement_text' => $info['announcementText'] ?? '',
                'announcement_enabled' => $info['announcementEnabled'],
            ],
            // US zones first (most likely), then everything else.
            'timezones' => [
                'common' => DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, 'US'),
                'all' => DateTimeZone::listIdentifiers(),
            ],
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $this->settings->save($request->settings());

        Toast::success('Settings saved.');

        return back();
    }
}
