<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariation extends Model
{
    protected $fillable = ['product_id', 'slug', 'label', 'color'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function skus(): HasMany
    {
        return $this->hasMany(Sku::class);
    }
}
