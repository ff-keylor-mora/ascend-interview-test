<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Services\PantrySettings;
use Inertia\Testing\AssertableInertia;

function validSettings(array $overrides = []): array
{
    return [
        'pantry_name' => 'Hope Community Pantry',
        'address' => '12 Main St, Springfield',
        'phone' => '+1 (555) 010-2030',
        'map_url' => 'https://maps.example.com/hope',
        'timezone' => 'America/Chicago',
        'announcement_text' => 'Closed Thursday due to snow',
        'announcement_enabled' => true,
        ...$overrides,
    ];
}

it('requires login', function (): void {
    $this->get('/admin/settings')->assertRedirect('/admin/login');
    $this->put('/admin/settings', validSettings())->assertRedirect('/admin/login');
});

it('shows defaults before anything is saved', function (): void {
    config(['pantry.name' => 'Food Pantry', 'pantry.timezone' => 'America/New_York']);

    actingAsAdmin()->get('/admin/settings')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Settings/Edit')
            ->where('settings.pantry_name', 'Food Pantry')
            ->where('settings.timezone', 'America/New_York')
            ->where('settings.announcement_enabled', false)
            ->has('timezones.common')
            ->has('timezones.all'));
});

it('saves the settings', function (): void {
    actingAsAdmin()->put('/admin/settings', validSettings())
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Settings saved.');

    expect(app(PantrySettings::class)->get())->toBe([
        'name' => 'Hope Community Pantry',
        'address' => '12 Main St, Springfield',
        'phone' => '+1 (555) 010-2030',
        'mapUrl' => 'https://maps.example.com/hope',
        'timezone' => 'America/Chicago',
        'announcementText' => 'Closed Thursday due to snow',
        'announcementEnabled' => true,
    ])->and(Setting::timezone())->toBe('America/Chicago')
        ->and(app(PantrySettings::class)->activeAnnouncement())->toBe('Closed Thursday due to snow');
});

it('keeps the announcement text when it is turned off', function (): void {
    actingAsAdmin()->put('/admin/settings', validSettings(['announcement_enabled' => false]))->assertSessionHasNoErrors();

    expect(app(PantrySettings::class)->activeAnnouncement())->toBeNull()
        ->and(app(PantrySettings::class)->get()['announcementText'])->toBe('Closed Thursday due to snow');
});

it('stores empty optional fields as null', function (): void {
    actingAsAdmin()->put('/admin/settings', validSettings(['address' => '  ', 'phone' => '', 'map_url' => '']))
        ->assertSessionHasNoErrors();

    expect(app(PantrySettings::class)->get())
        ->address->toBeNull()
        ->phone->toBeNull()
        ->mapUrl->toBeNull();
});

it('validates the settings', function (array $input, string $field): void {
    actingAsAdmin()->put('/admin/settings', validSettings($input))->assertSessionHasErrors($field);
})->with([
    'missing name' => [['pantry_name' => ''], 'pantry_name'],
    'bad phone' => [['phone' => 'call me'], 'phone'],
    'not a url' => [['map_url' => 'maps'], 'map_url'],
    'javascript url' => [['map_url' => 'javascript:alert(1)'], 'map_url'],
    'unknown timezone' => [['timezone' => 'Mars/Olympus'], 'timezone'],
    'announcement on but empty' => [['announcement_text' => ''], 'announcement_text'],
    'announcement too long' => [['announcement_text' => str_repeat('a', 281)], 'announcement_text'],
]);
