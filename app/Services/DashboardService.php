<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\ShopSetting;
use App\Models\Sku;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /** @return array<string, mixed> */
    public function build(): array
    {
        $settings = ShopSetting::current();
        $today = today();
        $yesterday = today()->subDay();

        $todayMetrics = $this->dayMetrics($today);
        $yesterdayMetrics = $this->dayMetrics($yesterday);

        $lowStockItems = $this->lowStockItems((float) $settings->low_stock_threshold, 5);
        $lowStockCount = Sku::query()
            ->where('stock', '<', (float) $settings->low_stock_threshold)
            ->count();

        return [
            'summary' => [
                'sales' => $this->metricWithDelta(
                    (int) $todayMetrics['sales'],
                    (int) $yesterdayMetrics['sales'],
                    $this->dailySparkline('total', 7)
                ),
                'orders' => $this->metricWithDelta(
                    (int) $todayMetrics['orders'],
                    (int) $yesterdayMetrics['orders'],
                    $this->dailySparkline('orders', 7)
                ),
                'meters' => $this->metricWithDelta(
                    (float) $todayMetrics['meters'],
                    (float) $yesterdayMetrics['meters'],
                    $this->dailySparkline('meters', 7),
                    1
                ),
                'low_stock' => [
                    'value' => $lowStockCount,
                    'delta' => null,
                    'delta_label' => 'Needs attention',
                    'sparkline' => [],
                    'tone' => 'warn',
                ],
            ],
            'salesOverview' => $this->salesOverview($today),
            'lowStockItems' => $lowStockItems,
            'topProducts' => $this->topProducts(5),
        ];
    }

    /** @return array<string, int|float> */
    private function dayMetrics(Carbon $day): array
    {
        $query = Sale::query()->whereDate('created_at', $day);

        return [
            'sales' => (int) (clone $query)->sum(DB::raw('total - refunded_amount')),
            'orders' => (int) (clone $query)->count(),
            'meters' => (float) (clone $query)->sum('meters'),
        ];
    }

    /** @return array<string, mixed> */
    private function metricWithDelta(int|float $current, int|float $previous, array $sparkline, int $decimals = 0): array
    {
        $delta = $this->deltaPercent((float) $current, (float) $previous);

        return [
            'value' => $decimals > 0 ? round((float) $current, $decimals) : (int) $current,
            'delta' => $delta,
            'delta_label' => 'vs yesterday',
            'sparkline' => $sparkline,
            'tone' => $delta === null ? 'neutral' : ($delta >= 0 ? 'up' : 'down'),
        ];
    }

    private function deltaPercent(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /** @return array<int, array{label: string, value: float|int}> */
    private function dailySparkline(string $field, int $days): array
    {
        $start = today()->subDays($days - 1);
        $rows = Sale::query()
            ->whereDate('created_at', '>=', $start)
            ->select(DB::raw('DATE(created_at) as day'), DB::raw(match ($field) {
                'orders' => 'COUNT(*) as value',
                'meters' => 'SUM(meters) as value',
                default => 'SUM(total - refunded_amount) as value',
            }))
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $points = [];
        $cursor = $start->copy();

        while ($cursor->lessThanOrEqualTo(today())) {
            $key = $cursor->toDateString();
            $points[] = [
                'label' => $cursor->format('D'),
                'value' => (float) ($rows[$key]->value ?? 0),
            ];
            $cursor->addDay();
        }

        return $points;
    }

    /** @return array<string, mixed> */
    private function salesOverview(Carbon $day): array
    {
        $rows = Sale::query()
            ->whereDate('created_at', $day)
            ->get(['total', 'refunded_amount', 'created_at']);

        $hourly = array_fill(0, 24, 0);
        foreach ($rows as $sale) {
            $hourly[(int) $sale->created_at->format('G')] += max(0, (int) $sale->total - (int) $sale->refunded_amount);
        }

        $points = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $points[] = [
                'hour' => $hour,
                'label' => $this->hourLabel($hour),
                'revenue' => $hourly[$hour],
            ];
        }

        $todayMetrics = $this->dayMetrics($day);
        $yesterdayMetrics = $this->dayMetrics($day->copy()->subDay());
        $orders = (int) $todayMetrics['orders'];
        $sales = (int) $todayMetrics['sales'];

        return [
            'period' => 'Today',
            'points' => $points,
            'totals' => [
                [
                    'label' => 'Total Sales',
                    'value' => $sales,
                    'prefix' => 'Rs ',
                    'delta' => $this->deltaPercent((float) $sales, (float) $yesterdayMetrics['sales']),
                ],
                [
                    'label' => 'Avg. Order Value',
                    'value' => $orders > 0 ? (int) round($sales / $orders) : 0,
                    'prefix' => 'Rs ',
                    'delta' => $this->deltaPercent(
                        $orders > 0 ? $sales / $orders : 0,
                        $yesterdayMetrics['orders'] > 0 ? $yesterdayMetrics['sales'] / $yesterdayMetrics['orders'] : 0
                    ),
                ],
                [
                    'label' => 'Total Transactions',
                    'value' => $orders,
                    'prefix' => '',
                    'delta' => $this->deltaPercent((float) $orders, (float) $yesterdayMetrics['orders']),
                ],
            ],
        ];
    }

    private function hourLabel(int $hour): string
    {
        return match ($hour) {
            0 => '12 AM',
            4 => '4 AM',
            8 => '8 AM',
            12 => '12 PM',
            16 => '4 PM',
            20 => '8 PM',
            default => '',
        };
    }

    /** @return array<int, array<string, mixed>> */
    private function lowStockItems(float $threshold, int $limit): array
    {
        return Sku::query()
            ->with(['variation.product'])
            ->where('stock', '<', $threshold)
            ->orderBy('stock')
            ->limit($limit)
            ->get()
            ->map(fn (Sku $sku) => [
                'code' => $sku->code,
                'name' => "{$sku->variation->product->name} — {$sku->variation->label}",
                'product_name' => $sku->variation->product->name,
                'color' => $sku->variation->color ?: $sku->variation->product->swatch_color,
                'stock' => (float) $sku->stock,
                'status' => $sku->stock <= 0 ? 'Out of stock' : 'Low stock',
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function topProducts(int $limit): array
    {
        $since = today()->subDays(30);

        $rows = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->leftJoin('skus', 'skus.code', '=', 'sale_items.sku_code')
            ->leftJoin('product_variations', 'product_variations.id', '=', 'skus.product_variation_id')
            ->leftJoin('products', 'products.id', '=', 'product_variations.product_id')
            ->where('sales.created_at', '>=', $since)
            ->select(
                'sale_items.name',
                DB::raw('SUM(sale_items.qty) as meters'),
                DB::raw('SUM(sale_items.line_total) as revenue'),
                DB::raw('MAX(products.swatch_color) as color'),
                DB::raw('MAX(product_variations.color) as variation_color')
            )
            ->groupBy('sale_items.name')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();

        return $rows->map(fn ($row) => [
            'name' => $row->name,
            'color' => $row->variation_color ?: $row->color ?: '#E2E8F0',
            'meters' => (float) $row->meters,
            'revenue' => (int) $row->revenue,
        ])->all();
    }
}
