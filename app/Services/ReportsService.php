<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportsService
{
    /** @return array<string, mixed> */
    public function buildReport(?Carbon $from = null, ?Carbon $to = null): array
    {
        $to ??= now()->endOfDay();
        $from ??= now()->startOfWeek()->startOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $days = max(1, $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1);
        $prevTo = $from->copy()->subDay()->endOfDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();

        $current = $this->periodMetrics($from, $to);
        $previous = $this->periodMetrics($prevFrom, $prevTo);

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'rangeLabel' => $this->rangeLabel($from, $to),
            'previousRangeLabel' => $this->rangeLabel($prevFrom, $prevTo),
            'periodLabel' => $this->periodLabel($from, $to),
            'summary' => $this->summaryWithDeltas($current, $previous),
            'categories' => $this->categoryBreakdown($from, $to),
            'topSkus' => $this->topSkus(10, $from, $to),
            'dailyOverview' => $this->dailyOverview($from, $to),
            'channels' => $this->channelBreakdown($from, $to),
        ];
    }

    /** @return array<string, int|float> */
    private function periodMetrics(Carbon $from, Carbon $to): array
    {
        $sales = Sale::query()
            ->whereBetween('created_at', [$from, $to]);

        $revenue = (int) (clone $sales)->sum(DB::raw('total - refunded_amount'));
        $orders = (int) (clone $sales)->count();
        $profit = (int) round($revenue * 0.37);

        return [
            'revenue' => $revenue,
            'orders' => $orders,
            'avg_order' => $orders > 0 ? round($revenue / $orders, 2) : 0,
            'profit' => $profit,
        ];
    }

    /** @param array<string, int|float> $current @param array<string, int|float> $previous */
    private function summaryWithDeltas(array $current, array $previous): array
    {
        return [
            'revenue' => [
                'value' => (int) $current['revenue'],
                'delta' => $this->deltaPercent((float) $current['revenue'], (float) $previous['revenue']),
            ],
            'orders' => [
                'value' => (int) $current['orders'],
                'delta' => $this->deltaPercent((float) $current['orders'], (float) $previous['orders']),
            ],
            'avg_order' => [
                'value' => (float) $current['avg_order'],
                'delta' => $this->deltaPercent((float) $current['avg_order'], (float) $previous['avg_order']),
            ],
            'profit' => [
                'value' => (int) $current['profit'],
                'delta' => $this->deltaPercent((float) $current['profit'], (float) $previous['profit']),
            ],
        ];
    }

    private function deltaPercent(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    public function categoryBreakdown(?Carbon $from = null, ?Carbon $to = null): array
    {
        $from ??= now()->startOfWeek();
        $to ??= now()->endOfDay();

        $rows = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('skus', 'skus.code', '=', 'sale_items.sku_code')
            ->join('product_variations', 'product_variations.id', '=', 'skus.product_variation_id')
            ->join('products', 'products.id', '=', 'product_variations.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereBetween('sales.created_at', [$from, $to])
            ->select('categories.name', DB::raw('SUM(sale_items.line_total) as revenue'))
            ->groupBy('categories.name')
            ->orderByDesc('revenue')
            ->get();

        $max = max(1, (float) $rows->max('revenue'));
        $total = max(1, (float) $rows->sum('revenue'));

        return $rows->map(fn ($row) => [
            'name' => $row->name,
            'revenue' => (int) $row->revenue,
            'bar_percent' => (int) round(((float) $row->revenue / $max) * 100),
            'share_percent' => round(((float) $row->revenue / $total) * 100, 1),
        ])->values()->all();
    }

    public function topSkus(int $limit = 10, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $from ??= now()->startOfWeek();
        $to ??= now()->endOfDay();

        $rows = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->leftJoin('skus', 'skus.code', '=', 'sale_items.sku_code')
            ->leftJoin('product_variations', 'product_variations.id', '=', 'skus.product_variation_id')
            ->whereBetween('sales.created_at', [$from, $to])
            ->select(
                'sale_items.sku_code',
                'sale_items.name',
                DB::raw('SUM(sale_items.qty) as meters'),
                DB::raw('SUM(sale_items.line_total) as revenue'),
                DB::raw('MAX(product_variations.color) as color')
            )
            ->groupBy('sale_items.sku_code', 'sale_items.name')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();

        $totalRevenue = max(1, (int) $rows->sum('revenue'));

        return $rows->map(fn ($row) => [
            'code' => $row->sku_code,
            'name' => $row->name,
            'color' => $row->color ?: '#E2E8F0',
            'meters' => (float) $row->meters,
            'revenue' => (int) $row->revenue,
            'share_percent' => round(((int) $row->revenue / $totalRevenue) * 100, 1),
        ])->values()->all();
    }

    public function dailyOverview(?Carbon $from = null, ?Carbon $to = null): array
    {
        $from ??= now()->startOfWeek()->startOfDay();
        $to ??= now()->endOfDay();

        $rows = Sale::query()
            ->whereBetween('created_at', [$from, $to])
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('SUM(total) as revenue'))
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $points = [];
        $cursor = $from->copy()->startOfDay();
        $end = $to->copy()->startOfDay();

        while ($cursor->lessThanOrEqualTo($end)) {
            $key = $cursor->toDateString();
            $points[] = [
                'label' => $cursor->format('D'),
                'date' => $key,
                'revenue' => (int) ($rows[$key]->revenue ?? 0),
            ];
            $cursor->addDay();
        }

        $max = max(1, ...array_column($points, 'revenue'));

        return array_map(fn ($point) => array_merge($point, [
            'height_percent' => (int) round(($point['revenue'] / $max) * 100),
        ]), $points);
    }

    public function channelBreakdown(?Carbon $from = null, ?Carbon $to = null): array
    {
        $from ??= now()->startOfWeek();
        $to ??= now()->endOfDay();

        $sales = Sale::query()->whereBetween('created_at', [$from, $to])->get(['total', 'refunded_amount', 'customer_phone']);
        $net = fn ($sale) => max(0, (int) $sale->total - (int) $sale->refunded_amount);
        $total = max(1, (int) $sales->sum($net));

        $whatsapp = (int) $sales->filter(fn ($sale) => filled($sale->customer_phone))->sum($net);
        $inStore = (int) $sales->sum($net) - $whatsapp;
        $online = 0;

        $channels = [
            ['name' => 'In-store', 'key' => 'store', 'revenue' => $inStore, 'color' => '#C5A059'],
            ['name' => 'Online', 'key' => 'online', 'revenue' => $online, 'color' => '#22C55E'],
            ['name' => 'WhatsApp', 'key' => 'whatsapp', 'revenue' => $whatsapp, 'color' => '#8B5CF6'],
        ];

        return array_map(fn ($channel) => array_merge($channel, [
            'percent' => round(($channel['revenue'] / $total) * 100, 1),
        ]), $channels);
    }

    public function rangeLabel(Carbon $from, Carbon $to): string
    {
        if ($from->isSameDay($to)) {
            return $from->format('M j, Y');
        }

        if ($from->year === $to->year) {
            return $from->format('M j').' – '.$to->format('M j, Y');
        }

        return $from->format('M j, Y').' – '.$to->format('M j, Y');
    }

    private function periodLabel(Carbon $from, Carbon $to): string
    {
        $today = now();

        if ($from->isSameDay($today->copy()->startOfDay()) && $to->isSameDay($today->copy()->endOfDay())) {
            return 'Today';
        }

        if ($from->equalTo($today->copy()->startOfWeek()->startOfDay())
            && $to->lessThanOrEqualTo($today->copy()->endOfWeek()->endOfDay())) {
            return 'This Week';
        }

        if ($from->equalTo($today->copy()->startOfMonth()->startOfDay())
            && $to->lessThanOrEqualTo($today->copy()->endOfMonth()->endOfDay())) {
            return 'This Month';
        }

        return 'Custom';
    }
}
