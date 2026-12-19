<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Models\Setting;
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
                ->with('listItem:id,product_id,list,is_active')
                ->get(['id', 'name'])
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'list' => $p->listItem?->list->value,
                ]),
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
        $list = $product->listItem?->list;

        $product->delete(); // list_items row goes with it (FK cascade)
        Setting::bumpContentVersion();

        Toast::success($list === null
            ? "Deleted “{$product->name}”."
            : "Deleted “{$product->name}” and removed it from {$list->label()}.");

        return back();
    }
}
