<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'category_id',
    'subcategory_id',
    'manufacturer_id',
    'name',
    'image',
    'composition',
    'description',
    'price',
])]
class Product extends Model
{
    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    public function stockItems(): HasMany
    {
        return $this->hasMany(StockItem::class);
    }

    public function totalQuantity(): int
    {
        return (int) $this->stockItems->sum('quantity');
    }

    public function isLowStock(): bool
    {
        return $this->totalQuantity() <= 3;
    }

    public function sizeRange(): string
    {
        $sorted = $this->stockItems
            ->filter(fn (StockItem $item) => $item->size !== null)
            ->sortBy(fn (StockItem $item) => (float) $item->size->value)
            ->values();

        if ($sorted->isEmpty()) {
            return '—';
        }

        $first = $sorted->first()->size->formattedValue();
        $last = $sorted->last()->size->formattedValue();

        return $first === $last ? $first : "{$first}–{$last}";
    }

    public function imageUrl(): string
    {
        if ($this->image && is_file(public_path('images/products/' . $this->image))) {
            return asset('images/products/' . $this->image);
        }

        return asset('images/picture.png');
    }
}
