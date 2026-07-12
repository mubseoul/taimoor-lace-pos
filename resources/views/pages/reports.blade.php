@extends('layouts.app')

@section('title', 'Reports')

@php
  $r = $report;
  $maxCat = max(1, collect($r['categories'])->max('revenue') ?: 1);
  $maxSkuPct = max(1, collect($r['topSkus'])->max('share_percent') ?: 1);

  $donutOffset = 0;
  $donutStops = [];
  foreach ($r['channels'] as $ch) {
    if ($ch['percent'] <= 0) continue;
    $donutStops[] = $ch['color'] . ' ' . $donutOffset . '% ' . ($donutOffset + $ch['percent']) . '%';
    $donutOffset += $ch['percent'];
  }
  $donutStyle = count($donutStops)
    ? 'background: conic-gradient(' . implode(', ', $donutStops) . ');'
    : 'background: #E2E8F0;';

  $points = $r['dailyOverview'];
  $chartW = 560;
  $chartH = 180;
  $padL = 36;
  $padR = 12;
  $padT = 12;
  $padB = 28;
  $plotW = $chartW - $padL - $padR;
  $plotH = $chartH - $padT - $padB;
  $maxY = max(1, collect($points)->max('revenue') ?: 1);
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
    $last = $coords[count($coords) - 1];
    $first = $coords[0];
    $baseY = $padT + $plotH;
    $areaPath = $linePath . ' L' . $last['x'] . ',' . $baseY . ' L' . $first['x'] . ',' . $baseY . ' Z';
  }
  $yTicks = [0, 0.25, 0.5, 0.75, 1];
@endphp

@section('content')
<div class="reports-page">
  <header class="reports-head">
    <div class="reports-head-text">
      <h2 class="reports-title">Reports</h2>
      <p class="reports-subtitle">Track your sales performance and top products.</p>
    </div>
    <div class="reports-actions">
      <form class="reports-range-form" method="get" action="{{ route('reports') }}" id="reports-range-form">
        <button type="button" class="reports-range-btn" id="reports-range-btn" aria-haspopup="dialog">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          <span id="reports-range-label">{{ $r['rangeLabel'] }}</span>
          <svg class="chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="reports-range-pop" id="reports-range-pop" hidden>
          <label>From<input type="date" name="date_from" value="{{ $filters['date_from'] }}"></label>
          <label>To<input type="date" name="date_to" value="{{ $filters['date_to'] }}"></label>
          <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        </div>
      </form>
      <button type="button" class="btn btn-gold" id="reports-export-btn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Export Report
      </button>
    </div>
  </header>

  <div class="reports-grid">
    {{-- Sales by Category --}}
    <section class="report-card report-card-wide">
      <div class="report-card-head">
        <div class="report-card-title">
          <h3>Sales by Category</h3>
          <button type="button" class="info-tip" title="Revenue share by product category for the selected period">i</button>
        </div>
        <span class="report-period-tag">{{ $r['periodLabel'] }}</span>
      </div>

      <div class="category-bars">
        @forelse($r['categories'] as $cat)
          <div class="category-bar-row">
            <div class="category-bar-label">
              <span class="category-icon" aria-hidden="true"></span>
              <span>{{ $cat['name'] }}</span>
            </div>
            <div class="category-bar-track">
              <div class="category-bar-fill" style="width: {{ round(($cat['revenue'] / $maxCat) * 100) }}%"></div>
            </div>
            <div class="category-bar-meta">
              <span class="category-pct">{{ $cat['share_percent'] }}%</span>
              <span class="category-amt">Rs {{ number_format($cat['revenue'], 0) }}</span>
            </div>
          </div>
        @empty
          <p class="muted">No category sales in this period.</p>
        @endforelse
      </div>

      <div class="report-stat-tiles">
        @foreach([
          ['label' => 'Total Revenue', 'value' => 'Rs ' . number_format($r['summary']['revenue']['value'], 0), 'delta' => $r['summary']['revenue']['delta']],
          ['label' => 'Total Sales', 'value' => number_format($r['summary']['orders']['value']), 'delta' => $r['summary']['orders']['delta']],
          ['label' => 'Avg. Order Value', 'value' => 'Rs ' . number_format($r['summary']['avg_order']['value'], 2), 'delta' => $r['summary']['avg_order']['delta']],
          ['label' => 'Total Profit', 'value' => 'Rs ' . number_format($r['summary']['profit']['value'], 0), 'delta' => $r['summary']['profit']['delta']],
        ] as $tile)
          <div class="report-stat-tile">
            <span class="report-stat-label">{{ $tile['label'] }}</span>
            <div class="report-stat-value-row">
              <strong>{{ $tile['value'] }}</strong>
              @if($tile['delta'] !== null)
                <span class="report-stat-delta {{ $tile['delta'] >= 0 ? 'up' : 'down' }}">
                  {{ $tile['delta'] >= 0 ? '+' : '' }}{{ number_format($tile['delta'], 1) }}%
                </span>
              @endif
            </div>
            <span class="report-stat-compare">vs {{ $r['previousRangeLabel'] }}</span>
          </div>
        @endforeach
      </div>
    </section>

    {{-- Top SKUs --}}
    <section class="report-card">
      <div class="report-card-head">
        <div class="report-card-title">
          <h3>Top SKUs</h3>
          <button type="button" class="info-tip" title="Best-selling products by meters sold">i</button>
        </div>
        <a href="{{ route('products') }}" class="report-link">View all</a>
      </div>

      <div class="sku-table-wrap">
        <table class="sku-table">
          <thead>
            <tr>
              <th>SKU</th>
              <th>Meters Sold</th>
              <th>Revenue</th>
              <th>% of Sales</th>
            </tr>
          </thead>
          <tbody>
            @forelse($r['topSkus'] as $sku)
              <tr>
                <td>
                  <div class="sku-cell">
                    <span class="sku-swatch" style="background: {{ $sku['color'] }}"></span>
                    <span>{{ $sku['code'] }}</span>
                  </div>
                </td>
                <td>{{ number_format($sku['meters'], 1) }} m</td>
                <td>Rs {{ number_format($sku['revenue'], 0) }}</td>
                <td>
                  <div class="sku-share-cell">
                    <div class="sku-share-bar"><span style="width: {{ round(($sku['share_percent'] / $maxSkuPct) * 100) }}%"></span></div>
                    <span>{{ $sku['share_percent'] }}%</span>
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="4" class="muted">No sales in this period.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    {{-- Sales Overview --}}
    <section class="report-card">
      <div class="report-card-head">
        <h3>Sales Overview</h3>
        <span class="report-period-tag">Daily</span>
      </div>
      <div class="overview-chart">
        <svg viewBox="0 0 {{ $chartW }} {{ $chartH }}" role="img" aria-label="Daily sales overview">
          @foreach($yTicks as $t)
            @php
              $ty = $padT + $plotH - ($t * $plotH);
              $val = $maxY * $t;
              $label = $val >= 1000 ? round($val / 1000, 1) . 'k' : round($val);
            @endphp
            <line x1="{{ $padL }}" y1="{{ $ty }}" x2="{{ $chartW - $padR }}" y2="{{ $ty }}" class="chart-grid"/>
            <text x="{{ $padL - 6 }}" y="{{ $ty + 4 }}" class="chart-axis" text-anchor="end">{{ $label }}</text>
          @endforeach
          @if($areaPath)
            <defs>
              <linearGradient id="overviewFill" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#C5A059" stop-opacity="0.35"/>
                <stop offset="100%" stop-color="#C5A059" stop-opacity="0.02"/>
              </linearGradient>
            </defs>
            <path d="{{ $areaPath }}" fill="url(#overviewFill)"/>
            <path d="{{ $linePath }}" fill="none" stroke="#C5A059" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          @else
            <text x="{{ $chartW / 2 }}" y="{{ $chartH / 2 }}" class="chart-empty" text-anchor="middle">No data</text>
          @endif
          @foreach($coords as $c)
            <text x="{{ $c['x'] }}" y="{{ $chartH - 6 }}" class="chart-axis" text-anchor="middle">{{ $c['label'] }}</text>
          @endforeach
        </svg>
      </div>
    </section>

    {{-- Sales by Channel --}}
    <section class="report-card">
      <div class="report-card-head">
        <h3>Sales by Channel</h3>
      </div>
      <div class="channel-chart">
        <div class="donut" style="{{ $donutStyle }}">
          <div class="donut-hole"></div>
        </div>
        <ul class="channel-legend">
          @foreach($r['channels'] as $ch)
            <li>
              <span class="channel-dot" style="background: {{ $ch['color'] }}"></span>
              <span class="channel-name">{{ $ch['name'] }}</span>
              <span class="channel-pct">{{ $ch['percent'] }}%</span>
            </li>
          @endforeach
        </ul>
      </div>
    </section>
  </div>
</div>

<script>window.TAIMOOR_REPORT = @json($r);</script>
@endsection
