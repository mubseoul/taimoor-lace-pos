<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\Sku;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    public function __construct(private CatalogService $catalog) {}

    public function bootstrap(): JsonResponse
    {
        return response()->json([
            'synced_at' => now()->toIso8601String(),
            'categories' => $this->catalog->categories(),
            'catalog' => $this->catalog->catalog(),
            'settings' => \App\Models\ShopSetting::current(),
            'pending_server_sales' => Sale::query()->count(),
        ]);
    }

    public function push(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sales' => ['required', 'array'],
            'sales.*.client_ref' => ['required', 'string', 'max:64'],
            'sales.*.receipt_no' => ['required', 'string', 'max:32'],
            'sales.*.items_count' => ['required', 'integer', 'min:1'],
            'sales.*.meters' => ['required', 'numeric', 'min:0'],
            'sales.*.subtotal' => ['required', 'integer', 'min:0'],
            'sales.*.discount_amount' => ['nullable', 'integer', 'min:0'],
            'sales.*.tax' => ['required', 'integer', 'min:0'],
            'sales.*.total' => ['required', 'integer', 'min:0'],
            'sales.*.cash_received' => ['required', 'integer', 'min:0'],
            'sales.*.payment_method' => ['required', 'string', 'max:20'],
            'sales.*.customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'sales.*.customer_name' => ['nullable', 'string', 'max:120'],
            'sales.*.customer_phone' => ['nullable', 'string', 'max:40'],
            'sales.*.sold_at' => ['nullable', 'date'],
            'sales.*.items' => ['required', 'array', 'min:1'],
            'sales.*.items.*.sku_code' => ['required', 'string', 'max:32'],
            'sales.*.items.*.name' => ['required', 'string', 'max:255'],
            'sales.*.items.*.qty' => ['required', 'numeric', 'min:0.1'],
            'sales.*.items.*.unit_price' => ['required', 'integer', 'min:0'],
            'sales.*.items.*.line_total' => ['required', 'integer', 'min:0'],
        ]);

        $cashierId = session('pos_cashier_id');
        $synced = [];

        foreach ($data['sales'] as $row) {
            $existing = Sale::query()->where('client_ref', $row['client_ref'])->first();
            if ($existing) {
                $synced[] = [
                    'client_ref' => $row['client_ref'],
                    'id' => $existing->id,
                    'receipt_no' => $existing->receipt_no,
                    'status' => 'duplicate',
                ];
                continue;
            }

            $sale = DB::transaction(function () use ($row, $cashierId) {
                $soldAt = isset($row['sold_at']) ? \Illuminate\Support\Carbon::parse($row['sold_at']) : now();
                $nextId = (Sale::query()->max('id') ?? 1000) + 1;
                $receiptNo = '#'.$nextId;

                $customerId = $row['customer_id'] ?? null;

                $sale = Sale::query()->create([
                    'client_ref' => $row['client_ref'],
                    'receipt_no' => $receiptNo,
                    'cashier_id' => $cashierId,
                    'customer_id' => $customerId,
                    'customer_name' => $row['customer_name'] ?? null,
                    'customer_phone' => $row['customer_phone'] ?? null,
                    'items_count' => $row['items_count'],
                    'meters' => $row['meters'],
                    'subtotal' => $row['subtotal'],
                    'discount_amount' => $row['discount_amount'] ?? 0,
                    'tax' => $row['tax'],
                    'total' => $row['total'],
                    'cash_received' => $row['cash_received'],
                    'payment_method' => $row['payment_method'],
                    'created_at' => $soldAt,
                    'updated_at' => $soldAt,
                ]);

                foreach ($row['items'] as $item) {
                    $sku = Sku::query()->where('code', $item['sku_code'])->first();

                    $sale->items()->create([
                        'sku_id' => $sku?->id,
                        'sku_code' => $item['sku_code'],
                        'name' => $item['name'],
                        'qty' => $item['qty'],
                        'unit_price' => $item['unit_price'],
                        'line_total' => $item['line_total'],
                    ]);

                    if ($sku) {
                        $sku->stock = max(0, (float) $sku->stock - (float) $item['qty']);
                        $sku->save();
                    }
                }

                if ($customerId) {
                    $customer = Customer::query()->find($customerId);
                    if ($customer) {
                        $customer->increment('orders_count');
                        $customer->increment('total_spent', (int) $row['total']);
                        $customer->update(['last_visit_at' => $soldAt]);
                    }
                }

                return $sale;
            });

            $synced[] = [
                'client_ref' => $row['client_ref'],
                'id' => $sale->id,
                'receipt_no' => $sale->receipt_no,
                'status' => 'created',
            ];
        }

        return response()->json([
            'synced_at' => now()->toIso8601String(),
            'results' => $synced,
        ]);
    }
}
