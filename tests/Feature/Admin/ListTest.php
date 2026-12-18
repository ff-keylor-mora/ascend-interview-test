<?php

declare(strict_types=1);

use App\Models\ListItem;
use App\Models\Product;
use App\Support\PantryList;
use Inertia\Testing\AssertableInertia;

it('requires login', function (): void {
    $this->get('/admin/needs')->assertRedirect('/admin/login');
    $this->post('/admin/lists/need/items', ['name' => 'Rice'])->assertRedirect('/admin/login');
});

it('shows each list with its items and all products for the search box', function (string $url, PantryList $list): void {
    ListItem::factory()->need()->create(['product_id' => Product::factory()->create(['name' => 'Rice'])]);
    ListItem::factory()->dontNeed()->create(['product_id' => Product::factory()->create(['name' => 'Glass jars'])]);
    Product::factory()->create(['name' => 'Beans']);

    actingAsAdmin()->get($url)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Lists/Show')
            ->where('list.key', $list->value)
            ->where('list.title', $list->label())
            ->has('items', 1)
            ->has('products', 3)
            ->where('products.0', ['id' => Product::findByName('Beans')?->id, 'name' => 'Beans', 'list' => null])
            ->where('products.1.list', 'dont_need'));
})->with([
    'need' => ['/admin/needs', PantryList::Need],
    "don't need" => ['/admin/dont-need', PantryList::DontNeed],
]);

it('lists items alphabetically', function (): void {
    foreach (['Pasta', 'beans', 'Rice'] as $name) {
        ListItem::factory()->need()->create(['product_id' => Product::factory()->create(['name' => $name])]);
    }

    actingAsAdmin()->get('/admin/needs')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('items.0.name', 'Beans')
        ->where('items.1.name', 'Pasta')
        ->where('items.2.name', 'Rice'));
});

describe('adding', function (): void {
    it('adds an existing product by id', function (): void {
        $rice = Product::factory()->create(['name' => 'Rice']);

        actingAsAdmin()->from('/admin/needs')
            ->post('/admin/lists/need/items', ['product_id' => $rice->id])
            ->assertRedirect('/admin/needs')
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Added “Rice” to What we need.']);

        expect(ListItem::sole()->list)->toBe(PantryList::Need);
    });

    it('creates a typed product and saves it to the general list', function (): void {
        actingAsAdmin()->post('/admin/lists/dont_need/items', ['name' => 'used clothes'])
            ->assertInertiaFlash('toast.message', 'Created “Used clothes” and added it to What we don’t need.');

        expect(Product::sole()->name)->toBe('Used clothes')
            ->and(ListItem::sole()->list)->toBe(PantryList::DontNeed);
    });

    it('moves a product from the other list and says so', function (): void {
        $item = ListItem::factory()->need()->create(['product_id' => Product::factory()->create(['name' => 'Rice'])]);

        actingAsAdmin()->post('/admin/lists/dont_need/items', ['product_id' => $item->product_id])
            ->assertInertiaFlash('toast.message', 'Moved “Rice” from What we need to What we don’t need.');

        expect(ListItem::count())->toBe(1)
            ->and($item->fresh()?->list)->toBe(PantryList::DontNeed);
    });

    it('tells the coordinator when the product is already there', function (): void {
        $item = ListItem::factory()->need()->create();

        actingAsAdmin()->post('/admin/lists/need/items', ['product_id' => $item->product_id])
            ->assertInertiaFlash('toast.type', 'info');
    });

    it('validates input', function (): void {
        actingAsAdmin()->post('/admin/lists/need/items', [])->assertSessionHasErrors('name');
        actingAsAdmin()->post('/admin/lists/need/items', ['product_id' => 999])->assertSessionHasErrors('product_id');
        actingAsAdmin()->post('/admin/lists/need/items', ['name' => str_repeat('a', 101)])->assertSessionHasErrors('name');
    });

    it('rejects unknown lists', function (): void {
        actingAsAdmin()->post('/admin/lists/maybe/items', ['name' => 'Rice'])->assertNotFound();
    });
});

it('hides and re-shows an item (uncheck)', function (): void {
    $item = ListItem::factory()->need()->create(['product_id' => Product::factory()->create(['name' => 'Rice'])]);

    actingAsAdmin()->patch("/admin/list-items/{$item->id}", ['is_active' => false])
        ->assertInertiaFlash('toast.message', '“Rice” is hidden from the public page.');
    expect($item->fresh()?->is_active)->toBeFalse();

    actingAsAdmin()->patch("/admin/list-items/{$item->id}", ['is_active' => true]);
    expect($item->fresh()?->is_active)->toBeTrue();
});

it('removes an item from the list but keeps the product', function (): void {
    $item = ListItem::factory()->need()->create(['product_id' => Product::factory()->create(['name' => 'Rice'])]);

    actingAsAdmin()->delete("/admin/list-items/{$item->id}")
        ->assertInertiaFlash('toast.message', 'Removed “Rice” from What we need.');

    expect(ListItem::count())->toBe(0)->and(Product::count())->toBe(1);
});

it('deleting a product removes it from its list', function (): void {
    $item = ListItem::factory()->need()->create(['product_id' => Product::factory()->create(['name' => 'Rice'])]);

    actingAsAdmin()->delete("/admin/products/{$item->product_id}")
        ->assertInertiaFlash('toast.message', 'Deleted “Rice” and removed it from What we need.');

    expect(ListItem::count())->toBe(0);
});

it('shows which list each product is on in the products page', function (): void {
    ListItem::factory()->dontNeed()->create(['product_id' => Product::factory()->create(['name' => 'Rice'])]);

    actingAsAdmin()->get('/admin/products')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('products.0.list', 'dont_need'));
});
