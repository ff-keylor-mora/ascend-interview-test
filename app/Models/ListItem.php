<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\PantryList;
use Database\Factories\ListItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property PantryList $list
 * @property bool $is_active
 * @property-read Product $product
 */
class ListItem extends Model
{
    /** @use HasFactory<ListItemFactory> */
    use HasFactory;

    protected $fillable = ['product_id', 'list', 'is_active'];

    protected $attributes = ['is_active' => true];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'list' => PantryList::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @param  Builder<ListItem>  $query
     * @return Builder<ListItem>
     */
    public function scopeOnList(Builder $query, PantryList $list): Builder
    {
        return $query->where('list', $list->value);
    }

    /**
     * @param  Builder<ListItem>  $query
     * @return Builder<ListItem>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Alphabetical by product name (easier to scan than insertion order).
     *
     * @param  Builder<ListItem>  $query
     * @return Builder<ListItem>
     */
    public function scopeByProductName(Builder $query): Builder
    {
        return $query
            ->join('products', 'products.id', '=', 'list_items.product_id')
            ->orderBy('products.normalized_name')
            ->select('list_items.*');
    }
}
