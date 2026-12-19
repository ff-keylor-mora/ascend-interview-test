<?php

declare(strict_types=1);

use App\Models\ListItem;
use App\Models\Product;
use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\WeeklyShift;
use App\Services\PantrySettings;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    Setting::put('timezone', 'America/New_York');
    Setting::put('pantry_name', 'Hope Pantry');
    WeeklyShift::factory()->create(['weekday' => 2, 'opens_at' => '09:00', 'closes_at' => '12:00', 'note' => 'Bring your own bags']);
    WeeklyShift::factory()->create(['weekday' => 4, 'opens_at' => '10:00', 'closes_at' => '13:00']);
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00', 'America/New_York')); // Tuesday, open
});

function onList(string $name, string $list, bool $active = true): ListItem
{
    return ListItem::factory()->create([
        'product_id' => Product::factory()->create(['name' => $name]),
        'list' => $list,
        'is_active' => $active,
    ]);
}

describe('public page', function (): void {
    it('is public and does not need JavaScript to show everything', function (): void {
        onList('Rice', 'need');
        onList('Canned tuna', 'need');
        onList('Glass jars', 'dont_need');

        $this->get('/')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-cache, private')
            ->assertSeeInOrder(['Hope Pantry', 'Open now', 'Closes at 12:00 PM', 'Today:', '9:00 AM – 12:00 PM'])
            ->assertSeeInOrder(['What we need', 'Canned tuna', 'Rice'])
            ->assertSeeInOrder(['What we don’t need', 'Glass jars'])
            ->assertSeeInOrder(['Opening hours', 'Today', 'Bring your own bags', 'Tomorrow', 'Thursday', '10:00 AM – 1:00 PM']);
    });

    it('shows when the lists were updated, between the lists and the hours', function (): void {
        onList('Rice', 'need');

        $this->get('/')->assertSeeInOrder(['What we don’t need', 'Lists updated', 'Opening hours']);
    });

    it('has no staff login link', function (): void {
        $this->get('/')->assertDontSee('Staff login')->assertDontSee('/admin/login');
    });

    it('has a section link bar with an entry for each section', function (): void {
        $this->get('/')->assertDontSee('href="#status"', false)->assertSeeInOrder(['href="#need"', 'href="#dont-need"', 'href="#hours"'], false);
    });

    it('hides unchecked items', function (): void {
        onList('Rice', 'need');
        onList('Old cereal', 'need', active: false);

        $this->get('/')->assertSee('Rice')->assertDontSee('Old cereal');
    });

    it('shows closed status with the next opening', function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-12-22 13:00', 'America/New_York'));

        $this->get('/')->assertSee('Closed now')->assertSee('Opens Thursday at 10:00 AM')->assertSee('status--closed', false);
    });

    it('shows special dates and their notes in the week', function (): void {
        ScheduleOverride::create(['date' => '2026-12-24', 'is_closed' => true, 'note' => 'Closed for Christmas Eve']);

        $this->get('/')->assertSeeInOrder(['Thursday', 'Closed', 'Closed for Christmas Eve']);
    });

    it('shows friendly empty states', function (): void {
        $this->get('/')
            ->assertSee('Nothing specific right now')
            ->assertSee('No restrictions at the moment.');
    });

    it('shows the announcement only when it is on', function (): void {
        Setting::put('announcement_text', 'Closed Thursday due to snow');

        $this->get('/')->assertDontSee('Closed Thursday due to snow');

        Setting::put('announcement_enabled', '1');

        $this->get('/')->assertSee('Closed Thursday due to snow');
    });

    it('shows contact details with a tap-to-call link', function (): void {
        app(PantrySettings::class)->save([
            'pantry_name' => 'Hope Pantry', 'address' => '12 Main St', 'phone' => '+1 (555) 010-2030',
            'map_url' => 'https://maps.example.com/x', 'timezone' => 'America/New_York',
            'announcement_text' => null, 'announcement_enabled' => false,
        ]);

        $this->get('/')
            ->assertSee('12 Main St')
            ->assertSee('href="tel:+15550102030"', false)
            ->assertSee('href="https://maps.example.com/x"', false);
    });

    it('escapes user-entered text', function (): void {
        onList('<script>alert(1)</script>', 'need');

        $this->get('/')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    });
});

describe('snapshot API (live updates)', function (): void {
    it('returns every section as server-rendered HTML with an ETag', function (): void {
        onList('Rice', 'need');

        $response = $this->getJson('/api/public/snapshot')->assertOk()->assertHeader('ETag');

        expect($response->json('sections'))->toHaveKeys(['announcement', 'status', 'need', 'dont-need', 'hours', 'info', 'updated'])
            ->and($response->json('sections.need'))->toContain('Rice')
            ->and($response->headers->get('ETag'))->toBe('"'.$response->json('etag').'"');
    });

    it('answers 304 when nothing changed', function (): void {
        $etag = $this->getJson('/api/public/snapshot')->headers->get('ETag');

        $this->getJson('/api/public/snapshot', ['If-None-Match' => $etag])->assertStatus(304);
    });

    it('sends new data after the coordinator changes a list', function (): void {
        $etag = $this->getJson('/api/public/snapshot')->headers->get('ETag');

        onList('Baby formula', 'need');

        $this->getJson('/api/public/snapshot', ['If-None-Match' => $etag])
            ->assertOk()
            ->assertJsonPath('sections.need', fn (string $html) => str_contains($html, 'Baby formula'));
    });

    it('sends new data when the pantry opens or closes, even without edits', function (): void {
        $etag = $this->getJson('/api/public/snapshot')->headers->get('ETag');

        $this->travelTo(CarbonImmutable::parse('2026-12-22 12:00', 'America/New_York'));

        $this->getJson('/api/public/snapshot', ['If-None-Match' => $etag])
            ->assertOk()
            ->assertJsonPath('sections.status', fn (string $html) => str_contains($html, 'Closed now'));
    });

    it('uses the same markup as the page', function (): void {
        onList('Rice', 'need');

        $page = $this->get('/')->getContent();
        $need = $this->getJson('/api/public/snapshot')->json('sections.need');

        expect($page)->toContain(trim($need));
    });
});
