@extends('layouts.app')

@section('title', 'Dashboard')

@php
  $d = $dashboard;
  $s = $d['summary'];

  $statCards = [
    ['key' => 'sales', 'label' => "Today's Sales", 'format' => 'currency', 'icon' => 'cart', 'color' => '#8B5CF6'],
    ['key' => 'orders', 'label' => 'Orders', 'format' => 'number', 'icon' => 'orders', 'color' => '#22C55E'],
    ['key' => 'meters', 'label' => 'Meters Sold', 'format' => 'meters', 'icon' => 'ruler', 'color' => '#3B82F6'],
    ['key' => 'low_stock', 'label' => 'Low Stock Items', 'format' => 'number', 'icon' => 'box', 'color' => '#F97316'],
  ];

  $sparkline = function (array $points, string $stroke, int $w = 88, int $h = 36): string {
    if (!count($points)) return '';
    $max = max(1, ...array_column($points, 'value'));
    $count = count($points);
    $coords = [];
    foreach ($points as $i => $p) {
      $x = $count === 1 ? $w / 2 : ($i / ($count - 1)) * $w;
      $y = $h - (($p['value'] / $max) * ($h - 4)) - 2;
      $coords[] = round($x, 1) . ',' . round($y, 1);
    }
    return 'M' . implode(' L', $coords);
  };

  $overview = $d['salesOverview'];
  $chartW = 640;
  $chartH = 220;
  $padL = 48;
  $padR = 16;
  $padT = 16;
  $padB = 36;
  $plotW = $chartW - $padL - $padR;
  $plotH = $chartH - $padT - $padB;
  $points = $overview['points'];
  $maxY = max(1, ...array_column($points, 'revenue'));
  $count = max(1, count($points));
  $coords = [];
  foreach ($points as $i => $p) {
    $x = $padL + ($count === 1 ? $plotW / 2 : ($i / ($count - 1)) * $plotW);
    $y = $padT + $plotH - (($p['revenue'] / $maxY) * $plotH);
    $coords[] = ['x' => round($x, 1), 'y' => round($y, 1), 'label' => $p['label']];
  }
  $linePath = '';
  $areaPath = '';
  if (count($coords)) {
    $linePath = 'M' . $coords[0]['x'] . ',' . $coords[0]['y'];
    foreach (array_slice($coords, 1) as $c) {
      $linePath .= ' L' . $c['x'] . ',' . $c['y'];
    }
    $baseY = $padT + $plotH;
    $areaPath = $linePath . ' L' . $coords[count($coords)-1]['x'] . ',' . $baseY . ' L' . $coords[0]['x'] . ',' . $baseY . ' Z';
  }
  $yTicks = [0, 0.25, 0.5, 0.75, 1];
@endphp

@section('content')
<div class="dashboard-page">
  <header class="dashboard-head">
    <div>
      <h2 class="dashboard-title">Dashboard</h2>
      <p class="dashboard-subtitle">Overview of your business at a glance.</p>
    </div>
  </header>

  <div class="dash-stat-grid">
    @foreach($statCards as $card)
      @php $metric = $s[$card['key']]; @endphp
      <article class="dash-stat-card">
        <div class="dash-stat-top">
          <span class="dash-stat-icon" style="background: {{ $card['color'] }}15; color: {{ $card['color'] }}">
            @if($card['icon'] === 'cart')
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>
            @elseif($card['icon'] === 'orders')
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            @elseif($card['icon'] === 'ruler')
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 6H3"/><path d="M21 10H8"/><path d="M21 14H8"/><path d="M21 18H3"/></svg>
            @else
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/></svg>
            @endif
          </span>
          @if($card['key'] === 'low_stock')
            <a href="{{ route('inventory') }}" class="dash-stat-link" aria-label="View inventory">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
            </a>
          @endif
        </div>
        <div class="dash-stat-body">
          <div>
            <span class="dash-stat-label">{{ $card['label'] }}</span>
            <strong class="dash-stat-value">
              @if($card['format'] === 'currency')
                Rs {{ number_format($metric['value']) }}
              @elseif($card['format'] === 'meters')
                {{ number_format($metric['value'], 1) }} m
              @else
                {{ number_format($metric['value']) }}
              @endif
            </strong>
            @if($metric['delta'] !== null)
              <span class="dash-stat-delta {{ $metric['tone'] === 'down' ? 'down' : 'up' }}">
                {{ $metric['delta'] >= 0 ? '↑' : '↓' }} {{ abs($metric['delta']) }}% {{ $metric['delta_label'] }}
              </span>
            @else
              <span class="dash-stat-delta warn">{{ $metric['delta_label'] ?? '—' }}</span>
            @endif
          </div>
          @if(!empty($metric['sparkline']))
            <svg class="dash-sparkline" viewBox="0 0 88 36" aria-hidden="true">
              <path d="{{ $sparkline($metric['sparkline'], $card['color']) }}" fill="none" stroke="{{ $card['color'] }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          @endif
        </div>
      </article>
    @endforeach
  </div>

  <div class="dash-grid-main">
    <section class="dash-card dash-card-wide">
      <div class="dash-card-head">
        <h3>Sales Overview</h3>
        <span class="dash-period-tag">{{ $overview['period'] }}</span>
      </div>
      <div class="dash-chart-wrap">
        <svg viewBox="0 0 {{ $chartW }} {{ $chartH }}" class="dash-chart" role="img" aria-label="Sales overview chart">
          @foreach($yTicks as $t)
            @php
              $ty = $padT + $plotH - ($t * $plotH);
              $val = $maxY * $t;
              $label = $val >= 1000 ? round($val / 1000, 1) . 'K' : round($val);
            @endphp
            <line x1="{{ $padL }}" y1="{{ $ty }}" x2="{{ $chartW - $padR }}" y2="{{ $ty }}" class="dash-chart-grid"/>
            <text x="{{ $padL - 8 }}" y="{{ $ty + 4 }}" class="dash-chart-axis" text-anchor="end">{{ $label }}</text>
          @endforeach
          @if($areaPath)
            <defs>
              <linearGradient id="dashAreaFill" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#8B5CF6" stop-opacity="0.28"/>
                <stop offset="100%" stop-color="#8B5CF6" stop-opacity="0.02"/>
              </linearGradient>
            </defs>
            <path d="{{ $areaPath }}" fill="url(#dashAreaFill)"/>
            <path d="{{ $linePath }}" fill="none" stroke="#8B5CF6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
          @endif
          @foreach($coords as $c)
            @if($c['label'])
              <text x="{{ $c['x'] }}" y="{{ $chartH - 10 }}" class="dash-chart-axis" text-anchor="middle">{{ $c['label'] }}</text>
            @endif
          @endforeach
        </svg>
      </div>
      <div class="dash-overview-totals">
        @foreach($overview['totals'] as $total)
          <div class="dash-overview-tile">
            <span class="dash-overview-label">{{ $total['label'] }}</span>
            <strong>{{ ($total['prefix'] ?? '') . number_format($total['value']) }}</strong>
            @if($total['delta'] !== null)
              <span class="dash-stat-delta {{ $total['delta'] >= 0 ? 'up' : 'down' }}">{{ $total['delta'] >= 0 ? '+' : '' }}{{ $total['delta'] }}%</span>
            @endif
          </div>
        @endforeach
      </div>
    </section>

    <section class="dash-card">
      <div class="dash-card-head">
        <h3>Low Stock Alert</h3>
        <a href="{{ route('inventory') }}" class="dash-link">View all</a>
      </div>
      <div class="dash-stock-list">
        @forelse($d['lowStockItems'] as $item)
          <div class="dash-stock-row">
            <span class="dash-stock-swatch" style="background: {{ $item['color'] }}"></span>
            <div class="dash-stock-info">
              <span class="dash-stock-sku">{{ $item['code'] }}</span>
              <span class="dash-stock-name">{{ $item['product_name'] }}</span>
            </div>
            <span class="dash-stock-qty">{{ number_format($item['stock'], 1) }} m</span>
            <span class="dash-stock-badge {{ $item['stock'] <= 0 ? 'out' : 'low' }}">{{ $item['status'] }}</span>
          </div>
        @empty
          <p class="muted dash-empty">All items are above the low stock threshold.</p>
        @endforelse
      </div>
    </section>
  </div>

  <div class="dash-grid-bottom">
    <section class="dash-card">
      <div class="dash-card-head">
        <h3>Quick Actions</h3>
      </div>
      <div class="dash-actions">
        <a href="{{ route('pos') }}" class="dash-action">
          <span class="dash-action-icon" style="background:#F3E8FF;color:#8B5CF6"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg></span>
          <span>Start New Sale</span>
        </a>
        <a href="{{ route('products') }}" class="dash-action">
          <span class="dash-action-icon" style="background:#DCFCE7;color:#16A34A"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></span>
          <span>Add Product</span>
        </a>
        <a href="{{ route('inventory') }}" class="dash-action">
          <span class="dash-action-icon" style="background:#DBEAFE;color:#2563EB"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/></svg></span>
          <span>Check Stock</span>
        </a>
        <a href="{{ route('sales') }}" class="dash-action">
          <span class="dash-action-icon" style="background:#FEF3C7;color:#D97706"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></span>
          <span>Sales History</span>
        </a>
        <a href="{{ route('reports') }}" class="dash-action">
          <span class="dash-action-icon" style="background:#EDE9FE;color:#7C3AED"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></span>
          <span>Reports</span>
        </a>
      </div>
    </section>

    <section class="dash-card">
      <div class="dash-card-head">
        <h3>Top Selling Products</h3>
        <a href="{{ route('reports') }}" class="dash-link">View all</a>
      </div>
      <div class="dash-top-table-wrap">
        <table class="dash-top-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Meters Sold</th>
              <th>Revenue</th>
            </tr>
          </thead>
          <tbody>
            @forelse($d['topProducts'] as $product)
              <tr>
                <td>
                  <div class="dash-product-cell">
                    <span class="dash-stock-swatch" style="background: {{ $product['color'] }}"></span>
                    <span>{{ $product['name'] }}</span>
                  </div>
                </td>
                <td>{{ number_format($product['meters'], 1) }} m</td>
                <td>Rs {{ number_format($product['revenue']) }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="muted dash-empty">No sales yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>
@endsection
