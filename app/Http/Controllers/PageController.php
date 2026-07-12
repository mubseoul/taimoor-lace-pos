<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ShopSetting;
use App\Services\CatalogService;
use App\Services\DashboardService;
use App\Services\ReportsService;
use App\Services\SaleHistoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private CatalogService $catalog,
        private DashboardService $dashboard,
        private ReportsService $reports,
        private SaleHistoryService $saleHistory,
    ) {}

    public function dashboard(): View
    {
        return $this->page('pages.dashboard', 'dashboard', 'Dashboard', [
            'topbar' => '',
            'dashboard' => $this->dashboard->build(),
        ]);
    }

    public function pos(): View
    {
        return $this->page('pages.pos', 'pos', 'POS', [
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name', 'phone']),
            'settings' => ShopSetting::current(),
        ]);
    }

    public function products(): View
    {
        return $this->page('pages.products', 'products', 'Products');
    }

    public function customers(): View
    {
        return $this->page('pages.customers', 'customers', 'Customers', [
            'customers' => Customer::query()->orderByDesc('last_visit_at')->paginate(25)->withQueryString(),
        ]);
    }

    public function sales(Request $request): View
    {
        $filters = [
            'period' => $request->string('period')->toString() ?: 'all',
            'date_from' => $request->string('date_from')->toString() ?: null,
            'date_to' => $request->string('date_to')->toString() ?: null,
            'customer_id' => $request->integer('customer_id') ?: null,
            'payment' => $request->string('payment')->toString() ?: null,
            'q' => $request->string('q')->toString() ?: null,
        ];

        $result = $this->saleHistory->filter($filters);

        $activeFilterCount = 0;
        if ($filters['date_from'] || $filters['date_to']) {
            $activeFilterCount++;
        } elseif (($filters['period'] ?? 'all') !== 'all') {
            $activeFilterCount++;
        }
        if ($filters['q']) {
            $activeFilterCount++;
        }
        if ($filters['customer_id']) {
            $activeFilterCount++;
        }
        if ($filters['payment']) {
            $activeFilterCount++;
        }

        return $this->page('pages.sales', 'sales', 'Sales History', [
            'sales' => $result['sales'],
            'summary' => $result['summary'],
            'filters' => $filters,
            'activePeriod' => $this->saleHistory->resolvePeriod($filters),
            'rangeLabel' => $this->saleHistory->formatRangeLabel($filters),
            'periodLabels' => $this->saleHistory->periodLabels(),
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name', 'phone']),
            'paymentMethods' => $this->saleHistory->paymentMethods(),
            'activeFilterCount' => $activeFilterCount,
        ]);
    }

    public function inventory(): View
    {
        $settings = ShopSetting::current();

        return $this->page('pages.inventory', 'inventory', 'Inventory', [
            'stockItems' => $this->catalog->paginatedStockLevels(25),
            'lowStockThreshold' => (float) $settings->low_stock_threshold,
        ]);
    }

    public function reports(Request $request): View
    {
        $from = $request->string('date_from')->toString();
        $to = $request->string('date_to')->toString();

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfWeek()->startOfDay();
        $toDate = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        $report = $this->reports->buildReport($fromDate, $toDate);

        return $this->page('pages.reports', 'reports', 'Reports', [
            'topbar' => '',
            'report' => $report,
            'filters' => [
                'date_from' => $fromDate->toDateString(),
                'date_to' => $toDate->toDateString(),
            ],
        ]);
    }

    public function settings(): View
    {
        return $this->page('pages.settings', 'settings', 'Settings', [
            'settings' => ShopSetting::current(),
        ]);
    }

    private function page(string $view, string $page, string $title, array $extra = []): View
    {
        return view($view, array_merge([
            'page' => $page,
            'title' => $title,
            'user' => session('pos_user', 'Taimoor'),
            'categories' => $this->catalog->categories(),
            'catalog' => $this->catalog->catalog(),
            'shopSettings' => ShopSetting::current(),
        ], $extra));
    }
}
