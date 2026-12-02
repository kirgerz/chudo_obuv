<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['value'])]
class Size extends Model
{
    public function stockItems(): HasMany
    {
        return $this->hasMany(StockItem::class);
    }

    public function formattedValue(): string
    {
        $num = (float) $this->value;

        return fmod($num, 1.0) === 0.0
            ? (string) (int) $num
            : number_format($num, 1, '.', '');
    }
}
