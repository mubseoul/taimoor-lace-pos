<?php

namespace App\Services;

use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SaleHistoryService
{
    /** @param array<string, mixed> $filters */
    public function filter(array $filters): array
    {
        $query = $this->buildQuery($filters);

        return [
            'summary' => [
                'count' => (clone $query)->count(),
                'revenue' => (int) (clone $query)->sum(DB::raw('total - refunded_amount')),
                'refunded' => (int) (clone $query)->sum('refunded_amount'),
                'meters' => (float) (clone $query)->sum('meters'),
            ],
            'sales' => (clone $query)
                ->with(['customer:id,name,phone', 'cashier:id,name'])
                ->latest()
                ->paginate(25)
                ->withQueryString(),
        ];
    }

    /** @param array<string, mixed> $filters */
    public function buildQuery(array $filters): Builder
    {
        $query = Sale::query();

        $this->applyDateFilter($query, $filters);
        $this->applyCustomerFilter($query, $filters);
        $this->applyPaymentFilter($query, $filters);
        $this->applySearchFilter($query, $filters);

        return $query;
    }

    /** @param array<string, mixed> $filters */
    private function applyDateFilter(Builder $query, array $filters): void
    {
        $from = $filters['date_from'] ?? null;
        $to = $filters['date_to'] ?? null;

        if ($from || $to) {
            if ($from) {
                $query->whereDate('created_at', '>=', $from);
            }
            if ($to) {
                $query->whereDate('created_at', '<=', $to);
            }

            return;
        }

        $period = $filters['period'] ?? 'all';

        match ($period) {
            'today' => $query->whereDate('created_at', today()),
            'yesterday' => $query->whereDate('created_at', today()->subDay()),
            'week' => $query->where('created_at', '>=', now()->startOfWeek()),
            'month' => $query->where('created_at', '>=', now()->startOfMonth()),
            default => null,
        };
    }

    /** @param array<string, mixed> $filters */
    private function applyCustomerFilter(Builder $query, array $filters): void
    {
        $customerId = $filters['customer_id'] ?? null;
        if ($customerId) {
            $query->where('customer_id', (int) $customerId);
        }
    }

    /** @param array<string, mixed> $filters */
    private function applyPaymentFilter(Builder $query, array $filters): void
    {
        $payment = $filters['payment'] ?? null;
        if ($payment) {
            $query->where('payment_method', $payment);
        }
    }

    /** @param array<string, mixed> $filters */
    private function applySearchFilter(Builder $query, array $filters): void
    {
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search === '') {
            return;
        }

        $like = '%'.$search.'%';

        $query->where(function (Builder $inner) use ($like, $search) {
            $inner->where('receipt_no', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('customer_phone', 'like', $like)
                ->orWhereHas('customer', fn (Builder $customer) => $customer
                    ->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like));

            if (is_numeric($search)) {
                $inner->orWhere('total', (int) $search);
            }
        });
    }

    public function paymentMethods(): array
    {
        return Sale::query()
            ->distinct()
            ->orderBy('payment_method')
            ->pluck('payment_method')
            ->filter()
            ->values()
            ->all();
    }

    /** @return array<string, string> */
    public function periodLabels(): array
    {
        return [
            'all' => 'All time',
            'today' => 'Today',
            'yesterday' => 'Yesterday',
            'week' => 'This week',
            'month' => 'This month',
            'custom' => 'Custom range',
        ];
    }

    public function resolvePeriod(array $filters): string
    {
        if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
            return 'custom';
        }

        return $filters['period'] ?? 'all';
    }

    public function formatRangeLabel(array $filters): ?string
    {
        $from = $filters['date_from'] ?? null;
        $to = $filters['date_to'] ?? null;

        if ($from && $to) {
            return Carbon::parse($from)->format('M j').' – '.Carbon::parse($to)->format('M j, Y');
        }

        if ($from) {
            return 'From '.Carbon::parse($from)->format('M j, Y');
        }

        if ($to) {
            return 'Until '.Carbon::parse($to)->format('M j, Y');
        }

        return null;
    }
}
