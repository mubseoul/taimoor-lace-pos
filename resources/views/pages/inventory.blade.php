@extends('layouts.app')

@section('title', 'Inventory')

@section('content')
<div class="page-head">
  <h1>Stock Levels</h1>
</div>
<div class="card">
  <div class="card-body" style="padding:0">
    <div class="table-wrap"><table>
      <thead><tr><th>SKU</th><th>Product</th><th>Width</th><th>On Hand</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse ($stockItems as $item)
        <tr data-sku-row="{{ $item['code'] }}">
          <td>{{ $item['code'] }}</td>
          <td>{{ $item['name'] }}</td>
          <td>{{ $item['width'] }}</td>
          <td class="stock-cell">{{ number_format($item['stock'], 1) }} m</td>
          <td class="status-cell">
            @if ($item['stock'] < $lowStockThreshold)
              <span class="badge badge-low">Low</span>
            @elseif ($item['stock'] < $lowStockThreshold * 2)
              <span class="badge badge-warn">OK</span>
            @else
              <span class="badge badge-ok">In Stock</span>
            @endif
          </td>
          <td><button type="button" class="btn btn-outline btn-sm adjust-stock-btn" data-code="{{ $item['code'] }}" data-stock="{{ $item['stock'] }}">+ Adjust</button></td>
        </tr>
        @empty
        <tr><td colspan="6" class="table-empty muted">No stock items found.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>
  @include('partials.pagination', ['paginator' => $stockItems])
</div>
@endsection
