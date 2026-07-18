@extends('layouts.app')

@section('title', 'Sales History')

@section('content')
<div class="page-head">
  <div>
    <h1>Sales History</h1>
    @if ($rangeLabel)
      <p class="page-sub muted">{{ $rangeLabel }}</p>
    @elseif ($activePeriod !== 'all')
      <p class="page-sub muted">{{ $periodLabels[$activePeriod] ?? '' }}</p>
    @endif
  </div>
  <div class="sales-filter-toolbar">
    @if ($activeFilterCount > 0)
      <a href="{{ route('sales') }}" class="icon-btn sales-filter-clear" aria-label="Clear filters" title="Clear filters">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </a>
    @endif
    <button type="button" class="icon-btn sales-filter-trigger{{ $activeFilterCount > 0 ? ' is-active' : '' }}" id="open-sales-filters" aria-label="Filter sales" title="Filter sales">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
      @if ($activeFilterCount > 0)
        <span class="sales-filter-badge">{{ $activeFilterCount }}</span>
      @endif
    </button>
  </div>
</div>

<div class="stats sales-stats">
  <div class="stat">
    <div class="stat-label">Sales</div>
    <div class="stat-value">{{ number_format($summary['count']) }}</div>
    <div class="stat-delta">Matching filters</div>
  </div>
  <div class="stat">
    <div class="stat-label">Revenue</div>
    <div class="stat-value">Rs {{ number_format($summary['revenue']) }}</div>
    <div class="stat-delta">
      Net after refunds
      @if ($summary['refunded'] > 0)
        · Rs {{ number_format($summary['refunded']) }} refunded
      @endif
    </div>
  </div>
  <div class="stat">
    <div class="stat-label">Meters</div>
    <div class="stat-value">{{ number_format($summary['meters'], 1) }} m</div>
    <div class="stat-delta">Fabric sold</div>
  </div>
</div>

<div class="card">
  <div class="card-body" style="padding:0">
    <div class="table-wrap">
      <table class="sales-table">
        <thead>
          <tr>
            <th>Receipt</th>
            <th>Date &amp; time</th>
            <th>Customer</th>
            <th>Items</th>
            <th>Meters</th>
            <th>Total</th>
            <th>Status</th>
            <th>Payment</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($sales as $sale)
            @php
              $customerLabel = $sale->customer?->name ?? ($sale->customer_name ?: 'Walk-in');
              $customerPhone = $sale->customer?->phone ?? $sale->customer_phone;
            @endphp
            <tr class="sales-row" data-sale-id="{{ $sale->id }}">
              <td><strong>{{ $sale->receipt_no }}</strong></td>
              <td>
                <span class="sales-date">{{ $sale->created_at->isToday() ? 'Today' : $sale->created_at->format('M j, Y') }}</span>
                <span class="sales-time muted">{{ $sale->created_at->format('g:i A') }}</span>
              </td>
              <td>
                <span class="sales-customer">{{ $customerLabel }}</span>
                @if ($customerPhone)
                  <span class="sales-phone muted">{{ $customerPhone }}</span>
                @endif
              </td>
              <td>{{ $sale->items_count }}</td>
              <td>{{ number_format($sale->meters, 1) }} m</td>
              <td><strong>Rs {{ number_format($sale->netTotal()) }}</strong></td>
              <td>
                @php $status = $sale->status ?? 'completed'; @endphp
                @if ($status === 'refunded')
                  <span class="badge badge-low">Refunded</span>
                @elseif ($status === 'partial_refund')
                  <span class="badge badge-warn">Partial refund</span>
                @else
                  <span class="badge badge-ok">Completed</span>
                @endif
              </td>
              <td><span class="badge badge-neutral">{{ $sale->payment_method }}</span></td>
              <td>
                <button type="button" class="btn btn-ghost btn-sm view-sale-btn" data-sale-id="{{ $sale->id }}">View</button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="sales-empty muted">No sales match your filters.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @include('partials.pagination', ['paginator' => $sales])
</div>
@endsection

@push('modals')
<div class="modal-bg" id="sales-filters-modal" aria-hidden="true">
  <div class="modal" role="dialog" aria-labelledby="sales-filters-title">
    <div class="modal-head">
      <div>
        <h2 id="sales-filters-title">Filter sales</h2>
        <p class="muted" style="margin:0.25rem 0 0;font-size:0.875rem">Date, customer, payment &amp; search</p>
      </div>
      <button type="button" class="btn btn-ghost" data-close="sales-filters-modal">×</button>
    </div>
    <form method="get" action="{{ route('sales') }}" id="sales-filter-form">
      <div class="modal-body sales-filters-body">
        <div class="field">
          <label>Period</label>
          <div class="sales-period-chips chips">
            @foreach (['all', 'today', 'yesterday', 'week', 'month'] as $period)
              <button type="submit" name="period" value="{{ $period }}"
                      class="chip{{ $activePeriod === $period ? ' active' : '' }}"
                      @if($activePeriod === $period) aria-current="true" @endif>
                {{ $periodLabels[$period] }}
              </button>
            @endforeach
            <button type="button" class="chip{{ $activePeriod === 'custom' ? ' active' : '' }}" id="toggle-custom-dates" aria-expanded="{{ $activePeriod === 'custom' ? 'true' : 'false' }}">
              Custom
            </button>
          </div>
        </div>

        <div class="sales-custom-dates{{ $activePeriod === 'custom' ? ' is-open' : '' }}" id="sales-custom-dates">
          <div class="field-row">
            <div class="field">
              <label for="filter-date-from">From</label>
              <input type="date" id="filter-date-from" name="date_from" value="{{ $filters['date_from'] }}">
            </div>
            <div class="field">
              <label for="filter-date-to">To</label>
              <input type="date" id="filter-date-to" name="date_to" value="{{ $filters['date_to'] }}">
            </div>
          </div>
        </div>

        <div class="field">
          <label for="filter-q">Search</label>
          <input type="search" id="filter-q" name="q" value="{{ $filters['q'] }}" placeholder="Receipt, customer, phone…" autocomplete="off">
        </div>
        <div class="field">
          <label for="filter-customer">Customer</label>
          <select id="filter-customer" name="customer_id">
            <option value="">All customers</option>
            @foreach ($customers as $customer)
              <option value="{{ $customer->id }}" @selected($filters['customer_id'] == $customer->id)>
                {{ $customer->name }}@if($customer->phone) · {{ $customer->phone }}@endif
              </option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label for="filter-payment">Payment</label>
          <select id="filter-payment" name="payment">
            <option value="">All methods</option>
            @foreach ($paymentMethods as $method)
              <option value="{{ $method }}" @selected($filters['payment'] === $method)>{{ $method }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="modal-foot">
        <a href="{{ route('sales') }}" class="btn btn-outline">Clear all</a>
        <button type="submit" class="btn btn-blue">Apply filters</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-bg" id="sale-detail-modal" aria-hidden="true">
  <div class="modal modal-wide" role="dialog" aria-labelledby="sale-detail-title">
    <div class="modal-head">
      <div>
        <h2 id="sale-detail-title">Sale details</h2>
        <p class="muted" id="sale-detail-subtitle"></p>
      </div>
      <button type="button" class="btn btn-ghost" data-close="sale-detail-modal">×</button>
    </div>
    <div class="modal-body" id="sale-detail-body">
      <p class="muted">Loading…</p>
    </div>
    <div class="modal-foot sale-detail-foot" id="sale-detail-foot" hidden></div>
  </div>
</div>
@endpush
