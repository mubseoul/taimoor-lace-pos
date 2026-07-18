<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'sku_id',
        'sku_code',
        'name',
        'qty',
        'unit_price',
        'line_total',
        'refunded_qty',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:1',
            'refunded_qty' => 'decimal:1',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function sku(): BelongsTo
    {
        return $this->belongsTo(Sku::class);
    }
}
