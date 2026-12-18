<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Products/Index', [
            'products' => Product::query()
                ->alphabetical()
                ->get(['id', 'name'])
                ->map(fn (Product $p) => ['id' => $p->id, 'name' => $p->name]),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create(['name' => $request->string('name')->toString()]);

        Toast::success("Added “{$product->name}”.");

        return back();
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update(['name' => $request->string('name')->toString()]);

        Toast::success("Renamed to “{$product->name}”.");

        return back();
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        Toast::success("Deleted “{$product->name}”.");

        return back();
    }
}
