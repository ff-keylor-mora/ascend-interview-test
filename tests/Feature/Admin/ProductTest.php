<?php

declare(strict_types=1);

use App\Models\Product;
use Inertia\Testing\AssertableInertia;

it('requires login', function (): void {
    $this->get('/admin/products')->assertRedirect('/admin/login');
    $this->post('/admin/products', ['name' => 'Rice'])->assertRedirect('/admin/login');
    expect(Product::count())->toBe(0);
});

it('lists products alphabetically', function (): void {
    Product::factory()->create(['name' => 'Pasta']);
    Product::factory()->create(['name' => 'beans']);

    actingAsAdmin()->get('/admin/products')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Products/Index')
            ->has('products', 2)
            ->where('products.0.name', 'Beans')
            ->where('products.1.name', 'Pasta'));
});

describe('adding', function (): void {
    it('adds a product with a cleaned-up name', function (): void {
        actingAsAdmin()->from('/admin/products')
            ->post('/admin/products', ['name' => '  canned   tuna '])
            ->assertRedirect('/admin/products')
            ->assertInertiaFlash('toast.message', 'Added “Canned tuna”.');

        expect(Product::sole())
            ->name->toBe('Canned tuna')
            ->normalized_name->toBe('canned tuna');
    });

    it('rejects a duplicate ignoring case and spaces', function (): void {
        Product::factory()->create(['name' => 'Canned tuna']);

        actingAsAdmin()->post('/admin/products', ['name' => 'CANNED  tuna'])
            ->assertSessionHasErrors(['name' => '“CANNED tuna” is already in the product list.']);

        expect(Product::count())->toBe(1);
    });

    it('requires a name', function (): void {
        actingAsAdmin()->post('/admin/products', ['name' => '   '])->assertSessionHasErrors('name');
    });

    it('limits the name length', function (): void {
        actingAsAdmin()->post('/admin/products', ['name' => str_repeat('a', 101)])->assertSessionHasErrors('name');
    });
});

describe('renaming', function (): void {
    it('renames a product', function (): void {
        $product = Product::factory()->create(['name' => 'Rice']);

        actingAsAdmin()->put("/admin/products/{$product->id}", ['name' => 'brown rice'])->assertSessionHasNoErrors();

        expect($product->fresh()?->name)->toBe('Brown rice');
    });

    it('allows changing only the capitalization', function (): void {
        $product = Product::factory()->create(['name' => 'Rice']);

        actingAsAdmin()->put("/admin/products/{$product->id}", ['name' => 'RICE'])->assertSessionHasNoErrors();

        expect($product->fresh()?->name)->toBe('RICE');
    });

    it('rejects a name used by another product', function (): void {
        Product::factory()->create(['name' => 'Pasta']);
        $rice = Product::factory()->create(['name' => 'Rice']);

        actingAsAdmin()->put("/admin/products/{$rice->id}", ['name' => 'pasta'])->assertSessionHasErrors('name');

        expect($rice->fresh()?->name)->toBe('Rice');
    });
});

it('deletes a product', function (): void {
    $product = Product::factory()->create(['name' => 'Rice']);

    actingAsAdmin()->delete("/admin/products/{$product->id}")
        ->assertInertiaFlash('toast.message', 'Deleted “Rice”.');

    expect(Product::count())->toBe(0);
});

it('sends the coordinator back to the page they first asked for after login', function (): void {
    config(['admin.email' => 'c@pantry.test', 'admin.password_hash' => bcrypt('correct-horse-battery')]);

    $this->get('/admin/products')->assertRedirect('/admin/login');

    $this->post('/admin/login', ['email' => 'c@pantry.test', 'password' => 'correct-horse-battery'])
        ->assertRedirect('/admin/products');
});
