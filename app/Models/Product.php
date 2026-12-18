<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\ProductName;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $name
 * @property string $normalized_name
 * @property-read ListItem|null $listItem
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = ['name'];

    protected static function booted(): void
    {
        // Keep name/normalized_name consistent no matter how the model is saved.
        static::saving(function (Product $product): void {
            $product->name = ProductName::display($product->name);
            $product->normalized_name = ProductName::normalize($product->name);
        });
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeAlphabetical(Builder $query): Builder
    {
        return $query->orderBy('normalized_name');
    }

    /**
     * The list this product is on, if any (a product is on at most one list).
     *
     * @return HasOne<ListItem, $this>
     */
    public function listItem(): HasOne
    {
        return $this->hasOne(ListItem::class);
    }

    public static function findByName(string $name): ?self
    {
        return self::query()->where('normalized_name', ProductName::normalize($name))->first();
    }
}
