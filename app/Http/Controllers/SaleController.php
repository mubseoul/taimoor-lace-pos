<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\JsonResponse;

class SaleController extends Controller
{
    public function show(Sale $sale): JsonResponse
    {
        $sale->load(['items', 'customer:id,name,phone', 'cashier:id,name']);

        return response()->json([
            'id' => $sale->id,
            'receipt_no' => $sale->receipt_no,
            'created_at' => $sale->created_at?->toIso8601String(),
            'customer_name' => $sale->customer?->name ?? $sale->customer_name,
            'customer_phone' => $sale->customer?->phone ?? $sale->customer_phone,
            'cashier_name' => $sale->cashier?->name,
            'items_count' => $sale->items_count,
            'meters' => (float) $sale->meters,
            'subtotal' => $sale->subtotal,
            'discount_amount' => $sale->discount_amount ?? 0,
            'tax' => $sale->tax,
            'total' => $sale->total,
            'cash_received' => $sale->cash_received,
            'payment_method' => $sale->payment_method,
            'items' => $sale->items->map(fn ($item) => [
                'sku_code' => $item->sku_code,
                'name' => $item->name,
                'qty' => (float) $item->qty,
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
            ])->values(),
        ]);
    }
}
