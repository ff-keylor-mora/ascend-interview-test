<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ListItem;
use App\Models\Product;
use App\Support\PantryList;
use Illuminate\Support\Facades\DB;

/**
 * Adds products to the need / don't-need lists while keeping them exclusive:
 * a product already on the other list is MOVED (same row, list column updated).
 */
final class ListManager
{
    public function add(PantryList $list, Product $product): ListAddResult
    {
        return DB::transaction(function () use ($list, $product): ListAddResult {
            /** @var ListItem|null $item */
            $item = ListItem::query()->where('product_id', $product->id)->lockForUpdate()->first();

            if ($item === null) {
                $item = ListItem::create(['product_id' => $product->id, 'list' => $list, 'is_active' => true]);

                return new ListAddResult($item, $product, ListAddOutcome::Added);
            }

            if ($item->list === $list) {
                $wasHidden = ! $item->is_active;
                $item->update(['is_active' => true]);

                return new ListAddResult($item, $product, $wasHidden ? ListAddOutcome::Reactivated : ListAddOutcome::AlreadyOnList);
            }

            $item->update(['list' => $list, 'is_active' => true]);

            return new ListAddResult($item, $product, ListAddOutcome::Moved);
        });
    }

    /**
     * Add by typed name: reuse the existing product (case/space-insensitive) or create it.
     */
    public function addByName(PantryList $list, string $name): ListAddResult
    {
        return DB::transaction(function () use ($list, $name): ListAddResult {
            $product = Product::findByName($name);
            $created = $product === null;
            $product ??= Product::create(['name' => $name]);

            $result = $this->add($list, $product);

            return $created ? $result->withOutcome(ListAddOutcome::CreatedAndAdded) : $result;
        });
    }

    public function setActive(ListItem $item, bool $active): void
    {
        $item->update(['is_active' => $active]);
    }

    public function remove(ListItem $item): void
    {
        $item->delete();
    }
}
