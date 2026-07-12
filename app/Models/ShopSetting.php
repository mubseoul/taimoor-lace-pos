<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopSetting extends Model
{
    protected $fillable = [
        'shop_name',
        'address',
        'phone',
        'tax_rate',
        'low_stock_threshold',
    ];

    protected function casts(): array
    {
        return [
            'tax_rate' => 'decimal:2',
            'low_stock_threshold' => 'decimal:1',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'shop_name' => 'Taimoor Lace',
            'address' => 'Main Bazaar, Lahore',
            'phone' => '042-1234567',
            'tax_rate' => 5,
            'low_stock_threshold' => 10,
        ]);
    }
}
