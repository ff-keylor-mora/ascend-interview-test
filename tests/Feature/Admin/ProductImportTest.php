<?php

declare(strict_types=1);

use App\Models\Product;
use Illuminate\Http\UploadedFile;

function importFixture(string $name): UploadedFile
{
    $path = base_path("tests/Fixtures/{$name}");

    return new UploadedFile($path, $name, null, null, true);
}

it('previews a CSV: skips header, blank rows and duplicates', function (): void {
    Product::factory()->create(['name' => 'Pasta']);

    $response = actingAsAdmin()->from('/admin/products')
        ->post('/admin/products/import/preview', ['file' => importFixture('products.csv')])
        ->assertRedirect('/admin/products')
        ->assertSessionHasNoErrors();

    $preview = inertiaFlash($response, 'importPreview');

    expect($preview['new'])->toBe(['Rice', 'Canned tuna', 'Peanut butter'])
        ->and($preview['duplicates'])->toBe(['Pasta', 'Rice'])
        ->and($preview['invalid'])->toBe([])
        ->and($preview['total'])->toBe(5)
        ->and(Product::count())->toBe(1); // nothing saved yet
});

it('previews an XLSX: reads only column A and flags names that are too long', function (): void {
    $preview = inertiaFlash(actingAsAdmin()
        ->post('/admin/products/import/preview', ['file' => importFixture('products.xlsx')]), 'importPreview');

    expect($preview['new'])->toBe(['Baby formula', 'Diapers', 'Cooking oil'])
        ->and($preview['duplicates'])->toBe(['Baby FORMULA'])
        ->and($preview['invalid'])->toHaveCount(1);
});

it('saves the previewed products', function (): void {
    $preview = inertiaFlash(actingAsAdmin()
        ->post('/admin/products/import/preview', ['file' => importFixture('products.csv')]), 'importPreview');

    actingAsAdmin()->post('/admin/products/import', ['token' => $preview['token']])
        ->assertInertiaFlash('toast.message', 'Imported 4 products.');

    expect(Product::alphabetical()->pluck('name')->all())->toBe(['Canned tuna', 'Pasta', 'Peanut butter', 'Rice']);
});

it('skips names added by someone else between preview and confirm', function (): void {
    $preview = inertiaFlash(actingAsAdmin()
        ->post('/admin/products/import/preview', ['file' => importFixture('products.csv')]), 'importPreview');

    Product::factory()->create(['name' => 'RICE']);

    actingAsAdmin()->post('/admin/products/import', ['token' => $preview['token']])
        ->assertInertiaFlash('toast.message', 'Imported 3 products.');

    expect(Product::count())->toBe(4);
});

it('cannot confirm the same preview twice', function (): void {
    $preview = inertiaFlash(actingAsAdmin()
        ->post('/admin/products/import/preview', ['file' => importFixture('products.csv')]), 'importPreview');

    actingAsAdmin()->post('/admin/products/import', ['token' => $preview['token']]);
    actingAsAdmin()->post('/admin/products/import', ['token' => $preview['token']])
        ->assertSessionHasErrors('token');
});

it('rejects unsupported files', function (): void {
    actingAsAdmin()
        ->post('/admin/products/import/preview', ['file' => UploadedFile::fake()->create('photo.png', 10, 'image/png')])
        ->assertSessionHasErrors(['file' => 'Use an Excel (.xlsx) or CSV (.csv) file.']);
});

it('rejects an empty file', function (): void {
    actingAsAdmin()
        ->post('/admin/products/import/preview', ['file' => UploadedFile::fake()->createWithContent('empty.csv', "\n\n")])
        ->assertSessionHasErrors('file');
});
