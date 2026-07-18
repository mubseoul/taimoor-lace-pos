<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Sku;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RefundService
{
    /** @param  array<int, array{id: int, qty: float}>  $lines */
    public function refund(Sale $sale, array $lines = [], ?string $note = null): Sale
    {
        if ($sale->status === 'refunded') {
            throw new InvalidArgumentException('This sale has already been fully refunded.');
        }

        $sale->load('items');

        if ($lines === []) {
            $lines = $sale->items->map(fn (SaleItem $item) => [
                'id' => $item->id,
                'qty' => $this->refundableQty($item),
            ])->filter(fn (array $line) => $line['qty'] > 0)->values()->all();
        }

        if ($lines === []) {
            throw new InvalidArgumentException('Nothing left to refund on this sale.');
        }

        $itemMap = $sale->items->keyBy('id');
        $refundSubtotal = 0;
        $refundMeters = 0.0;
        $validatedLines = [];

        foreach ($lines as $line) {
            $item = $itemMap->get($line['id'] ?? null);
            if (! $item) {
                throw new InvalidArgumentException('Invalid sale item selected.');
            }

            $qty = round((float) ($line['qty'] ?? 0), 1);
            $remaining = $this->refundableQty($item);

            if ($qty <= 0) {
                continue;
            }

            if ($qty > $remaining + 0.0001) {
                throw new InvalidArgumentException("Refund quantity exceeds available amount for {$item->name}.");
            }

            $refundSubtotal += (int) round($item->unit_price * $qty);
            $refundMeters += $qty;
            $validatedLines[] = ['item' => $item, 'qty' => $qty];
        }

        if ($validatedLines === []) {
            throw new InvalidArgumentException('Select at least one item to refund.');
        }

        $refundAmount = $this->calculateRefundAmount($sale, $refundSubtotal);

        return DB::transaction(function () use ($sale, $validatedLines, $refundAmount, $note) {
            foreach ($validatedLines as $line) {
                /** @var SaleItem $item */
                $item = $line['item'];
                $qty = $line['qty'];

                $item->refunded_qty = round((float) $item->refunded_qty + $qty, 1);
                $item->save();

                if ($item->sku_id) {
                    $sku = Sku::query()->lockForUpdate()->find($item->sku_id);
                    if ($sku) {
                        $sku->stock = round((float) $sku->stock + $qty, 1);
                        $sku->save();
                    }
                }
            }

            $sale->refresh()->load('items');
            $sale->refunded_amount = (int) $sale->refunded_amount + $refundAmount;
            $sale->refunded_at = now();
            if ($note) {
                $sale->refund_note = $note;
            }
            $sale->status = $this->resolveStatus($sale);
            $sale->save();

            if ($sale->customer_id) {
                $customer = Customer::query()->find($sale->customer_id);
                if ($customer) {
                    $customer->decrement('total_spent', $refundAmount);
                    if ($sale->status === 'refunded') {
                        $customer->decrement('orders_count');
                    }
                }
            }

            return $sale->fresh(['items', 'customer:id,name,phone', 'cashier:id,name']);
        });
    }

    public function refundableQty(SaleItem $item): float
    {
        return max(0, round((float) $item->qty - (float) $item->refunded_qty, 1));
    }

    private function calculateRefundAmount(Sale $sale, int $refundSubtotal): int
    {
        if ($refundSubtotal <= 0) {
            return 0;
        }

        if ($sale->subtotal <= 0) {
            return min($refundSubtotal, max(0, $sale->total - (int) $sale->refunded_amount));
        }

        $remainingTotal = max(0, $sale->total - (int) $sale->refunded_amount);
        $amount = (int) round($refundSubtotal / $sale->subtotal * $sale->total);

        return min($amount, $remainingTotal);
    }

    private function resolveStatus(Sale $sale): string
    {
        $fullyRefunded = $sale->items->every(
            fn (SaleItem $item) => $this->refundableQty($item) <= 0
        );

        return $fullyRefunded ? 'refunded' : 'partial_refund';
    }
}
