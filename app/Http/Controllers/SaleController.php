<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class SaleController extends Controller
{
    public function __construct(private RefundService $refunds) {}

    public function show(Sale $sale): JsonResponse
    {
        return response()->json($this->formatSale($sale));
    }

    public function refund(Request $request, Sale $sale): JsonResponse
    {
        $data = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'min:0.1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $updated = $this->refunds->refund(
                $sale,
                $data['items'] ?? [],
                $data['note'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => $updated->status === 'refunded' ? 'Sale fully refunded.' : 'Partial refund processed.',
            'sale' => $this->formatSale($updated),
        ]);
    }

    private function formatSale(Sale $sale): array
    {
        $sale->load(['items', 'customer:id,name,phone', 'cashier:id,name']);

        return [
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
            'net_total' => $sale->netTotal(),
            'cash_received' => $sale->cash_received,
            'payment_method' => $sale->payment_method,
            'status' => $sale->status ?? 'completed',
            'refunded_amount' => (int) ($sale->refunded_amount ?? 0),
            'refunded_at' => $sale->refunded_at?->toIso8601String(),
            'refund_note' => $sale->refund_note,
            'is_refundable' => $sale->isRefundable(),
            'items' => $sale->items->map(fn ($item) => [
                'id' => $item->id,
                'sku_code' => $item->sku_code,
                'name' => $item->name,
                'qty' => (float) $item->qty,
                'refunded_qty' => (float) ($item->refunded_qty ?? 0),
                'refundable_qty' => max(0, round((float) $item->qty - (float) ($item->refunded_qty ?? 0), 1)),
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
            ])->values(),
        ];
    }
}
