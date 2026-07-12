@extends('layouts.app')

@section('title', 'Settings')

@section('content')
<div class="page-head"><h1>Store Settings</h1></div>
<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Shop Info</h2></div>
    <div class="card-body">
      <div class="field"><label for="set-shop-name">Shop Name</label><input type="text" id="set-shop-name" value="{{ $settings->shop_name }}"></div>
      <div class="field"><label for="set-address">Address</label><textarea id="set-address" rows="2">{{ $settings->address }}</textarea></div>
      <div class="field"><label for="set-phone">Phone</label><input type="tel" id="set-phone" value="{{ $settings->phone }}"></div>
      <p class="settings-status" id="settings-shop-status" aria-live="polite"></p>
      <button type="button" class="btn btn-blue" id="save-shop-info">Save</button>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2>POS Options</h2></div>
    <div class="card-body">
      <div class="field"><label for="set-tax">Tax Rate (%)</label><input type="number" id="set-tax" value="{{ $settings->tax_rate }}" step="0.1" min="0"></div>
      <div class="field"><label for="set-low-stock">Low Stock Alert (meters)</label><input type="number" id="set-low-stock" value="{{ $settings->low_stock_threshold }}" step="0.1" min="0"></div>
      <div class="field"><label>Payment Methods</label><input type="text" value="Cash only" disabled></div>
      <p class="settings-status" id="settings-pos-status" aria-live="polite"></p>
      <button type="button" class="btn btn-blue" id="save-pos-options">Save</button>
    </div>
  </div>
</div>
@endsection
