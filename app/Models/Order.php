<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_date',
    'user_id',
    'customer_last_name',
    'customer_first_name',
    'customer_middle_name',
    'total_amount',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'total_amount' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customerFullName(): string
    {
        return trim(implode(' ', array_filter([
            $this->customer_last_name,
            $this->customer_first_name,
            $this->customer_middle_name,
        ])));
    }
}
