<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddListItemRequest;
use App\Models\ListItem;
use App\Models\Product;
use App\Services\ListManager;
use App\Support\PantryList;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ListController extends Controller
{
    public function __construct(private readonly ListManager $lists) {}

    public function show(PantryList $list): Response
    {
        return Inertia::render('Lists/Show', [
            'list' => [
                'key' => $list->value,
                'title' => $list->label(),
                'otherTitle' => $list->other()->label(),
                'otherPath' => $list->other()->adminPath(),
            ],
            'items' => ListItem::query()
                ->onList($list)
                ->byProductName()
                ->with('product:id,name')
                ->get()
                ->map(fn (ListItem $item) => [
                    'id' => $item->id,
                    'productId' => $item->product_id,
                    'name' => $item->product->name,
                    'isActive' => $item->is_active,
                ]),
            // All products, for the search box. `list` tells the UI where each product is now.
            'products' => Product::query()
                ->alphabetical()
                ->with('listItem:id,product_id,list')
                ->get(['id', 'name'])
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'list' => $p->listItem?->list->value,
                ]),
        ]);
    }

    public function store(AddListItemRequest $request, PantryList $list): RedirectResponse
    {
        $productId = $request->integer('product_id');

        $result = $productId > 0
            ? $this->lists->add($list, Product::findOrFail($productId))
            : $this->lists->addByName($list, $request->string('name')->toString());

        $result->listChanged() ? Toast::success($result->message()) : Toast::info($result->message());

        return back();
    }

    public function update(Request $request, ListItem $item): RedirectResponse
    {
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);

        $this->lists->setActive($item, (bool) $validated['is_active']);

        $name = $item->product->name;
        Toast::success($item->is_active ? "“{$name}” is shown on the public page." : "“{$name}” is hidden from the public page.");

        return back();
    }

    public function destroy(ListItem $item): RedirectResponse
    {
        $name = $item->product->name;
        $list = $item->list;

        $this->lists->remove($item);

        Toast::success("Removed “{$name}” from {$list->label()}.");

        return back();
    }
}
