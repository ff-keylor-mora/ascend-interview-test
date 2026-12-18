<?php

declare(strict_types=1);

use App\Models\ListItem;
use App\Models\Product;
use App\Services\ListAddOutcome;
use App\Services\ListManager;
use App\Support\PantryList;
use Illuminate\Database\UniqueConstraintViolationException;

beforeEach(function (): void {
    $this->lists = app(ListManager::class);
});

it('adds a product to a list', function (): void {
    $rice = Product::factory()->create(['name' => 'Rice']);

    $result = $this->lists->add(PantryList::Need, $rice);

    expect($result->outcome)->toBe(ListAddOutcome::Added)
        ->and($result->message())->toBe('Added “Rice” to What we need.')
        ->and(ListItem::sole())
        ->product_id->toBe($rice->id)
        ->list->toBe(PantryList::Need)
        ->is_active->toBeTrue();
});

it('moves a product from the other list instead of duplicating it', function (): void {
    $item = ListItem::factory()->dontNeed()->inactive()->create();

    $result = $this->lists->add(PantryList::Need, $item->product);

    expect($result->outcome)->toBe(ListAddOutcome::Moved)
        ->and($result->message())->toContain('from What we don’t need to What we need')
        ->and(ListItem::count())->toBe(1)
        ->and($item->fresh())
        ->list->toBe(PantryList::Need)
        ->is_active->toBeTrue();
});

it('re-shows a hidden item when it is added again', function (): void {
    $item = ListItem::factory()->need()->inactive()->create();

    $result = $this->lists->add(PantryList::Need, $item->product);

    expect($result->outcome)->toBe(ListAddOutcome::Reactivated)
        ->and($item->fresh()?->is_active)->toBeTrue();
});

it('does nothing when the product is already on the list', function (): void {
    $item = ListItem::factory()->need()->create();

    $result = $this->lists->add(PantryList::Need, $item->product);

    expect($result->outcome)->toBe(ListAddOutcome::AlreadyOnList)
        ->and($result->listChanged())->toBeFalse()
        ->and(ListItem::count())->toBe(1);
});

it('creates a new product when adding by an unknown name', function (): void {
    $result = $this->lists->addByName(PantryList::DontNeed, '  expired   bread ');

    expect($result->outcome)->toBe(ListAddOutcome::CreatedAndAdded)
        ->and($result->message())->toBe('Created “Expired bread” and added it to What we don’t need.')
        ->and(Product::sole()->name)->toBe('Expired bread')
        ->and(ListItem::sole()->list)->toBe(PantryList::DontNeed);
});

it('reuses an existing product when adding by name, ignoring case', function (): void {
    $rice = Product::factory()->create(['name' => 'Rice']);

    $result = $this->lists->addByName(PantryList::Need, 'RICE');

    expect($result->outcome)->toBe(ListAddOutcome::Added)
        ->and(Product::count())->toBe(1)
        ->and(ListItem::sole()->product_id)->toBe($rice->id);
});

it('enforces one list per product in the database', function (): void {
    $item = ListItem::factory()->need()->create();

    expect(fn () => ListItem::create(['product_id' => $item->product_id, 'list' => PantryList::DontNeed]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('removes list items when their product is deleted', function (): void {
    $item = ListItem::factory()->need()->create();

    $item->product->delete();

    expect(ListItem::count())->toBe(0);
});
