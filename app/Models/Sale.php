<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = [
        'client_ref',
        'receipt_no',
        'cashier_id',
        'customer_id',
        'customer_name',
        'customer_phone',
        'items_count',
        'meters',
        'subtotal',
        'discount_amount',
        'tax',
        'total',
        'cash_received',
        'payment_method',
        'status',
        'refunded_amount',
        'refunded_at',
        'refund_note',
    ];

    protected function casts(): array
    {
        return [
            'meters' => 'decimal:1',
            'refunded_at' => 'datetime',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(Cashier::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function netTotal(): int
    {
        return max(0, (int) $this->total - (int) $this->refunded_amount);
    }

    public function isRefundable(): bool
    {
        return $this->status !== 'refunded';
    }
}
