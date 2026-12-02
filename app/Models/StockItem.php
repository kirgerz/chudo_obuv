<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_id', 'size_id', 'quantity'])]
class StockItem extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function label(): string
    {
        $prod = $this->product?->name ?? 'Товар';
        $mfr = $this->product?->manufacturer?->name;
        $size = $this->size?->formattedValue() ?? '?';

        return $mfr ? "{$prod} ({$mfr}), размер {$size}" : "{$prod}, размер {$size}";
    }
}
