<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sku extends Model
{
    protected $fillable = [
        'product_variation_id',
        'slug',
        'code',
        'width',
        'pattern',
        'price',
        'stock',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'decimal:1',
            'price' => 'integer',
        ];
    }

    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class, 'product_variation_id');
    }
}
