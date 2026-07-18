@extends('layouts.shop')

@section('title', $product['name'] . ' — ' . $settings->shop_name)

@section('content')
<nav class="store-breadcrumb" aria-label="Breadcrumb">
  <a href="{{ route('shop') }}">Home</a>
  <span>/</span>
  <a href="{{ route('shop') }}#catalog">All Products</a>
  <span>/</span>
  <span aria-current="page">{{ $product['name'] }}</span>
</nav>

<section class="store-product-detail">
  <div class="store-product-gallery">
    @if($product['image'])
      <img src="{{ $product['image'] }}" alt="{{ $product['name'] }}" class="store-product-hero-img">
    @else
      <div class="store-product-hero-fallback" style="background: linear-gradient(135deg, {{ $product['color'] }}, color-mix(in srgb, {{ $product['color'] }} 55%, #141414))"></div>
    @endif
    <button type="button" class="store-wishlist store-wishlist-lg" aria-label="Add to wishlist">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
    </button>
  </div>

  <div class="store-product-info">
    <span class="store-product-category-badge">{{ $product['category'] }} Lace</span>
    <h1>{{ $product['product_name'] }}</h1>
    <p class="store-product-color-name">{{ $product['variation_label'] }}</p>

    <p class="store-product-price-lg">
      @if($product['price'] === $product['max_price'])
        Rs {{ number_format($product['price']) }} <span>/ meter</span>
      @else
        Rs {{ number_format($product['price']) }}–{{ number_format($product['max_price']) }} <span>/ meter</span>
      @endif
    </p>

    <span class="store-stock-badge {{ $product['in_stock'] ? 'in' : 'out' }} store-stock-badge-lg">
      {{ $product['in_stock'] ? 'In Stock' : 'Out of Stock' }}
    </span>

    @if(count($product['variations']) > 1)
      <div class="store-product-colors">
        <span class="store-product-colors-label">Color</span>
        <div class="store-product-color-options">
          @foreach($product['variations'] as $v)
            <a href="{{ $v['url'] }}"
               class="store-color-option {{ $v['active'] ? 'active' : '' }}"
               title="{{ $v['label'] }}"
               style="background: {{ $v['color'] }}"></a>
          @endforeach
        </div>
      </div>
    @endif

    <div class="store-product-skus-table-wrap">
      <h2>Available widths</h2>
      <table class="store-product-skus-table">
        <thead>
          <tr>
            <th>SKU</th>
            <th>Width</th>
            <th>Pattern</th>
            <th>Price</th>
            <th>Stock</th>
          </tr>
        </thead>
        <tbody>
          @foreach($product['skus'] as $sku)
            <tr>
              <td><strong>{{ $sku['code'] }}</strong></td>
              <td>{{ $sku['width'] }}</td>
              <td>{{ $sku['pattern'] }}</td>
              <td class="store-sku-price-cell">Rs {{ number_format($sku['price']) }}/m</td>
              <td>
                <span class="store-stock-badge {{ $sku['in_stock'] ? 'in' : 'out' }}">
                  {{ $sku['in_stock'] ? number_format($sku['stock'], 1) . ' m' : 'Out' }}
                </span>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="store-product-actions">
      @if($settings->phone)
        <a href="tel:{{ preg_replace('/\s+/', '', $settings->phone) }}" class="store-apply-btn store-apply-btn-inline">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
          Call to order
        </a>
      @endif
      <a href="{{ route('shop') }}#contact" class="store-outline-btn">Visit our store</a>
    </div>

    <div class="store-product-notes">
      <p>Sold by the meter · Premium quality lace · Wholesale &amp; retail available</p>
      @if($settings->address)
        <p class="muted">{{ $settings->address }}</p>
      @endif
    </div>
  </div>
</section>

@if(count($related))
  <section class="store-related">
    <div class="store-related-head">
      <h2>You may also like</h2>
      <a href="{{ route('shop') }}#catalog" class="store-clear-link">View all</a>
    </div>
    <div class="store-grid store-related-grid">
      @foreach($related as $item)
        <a href="{{ route('shop.product', [$item['product_slug'], $item['variation_slug']]) }}" class="store-product store-product-link">
          <div class="store-product-media">
            @if($item['image'])
              <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" loading="lazy">
            @else
              <div class="store-product-fallback" style="background: linear-gradient(135deg, {{ $item['color'] }}, color-mix(in srgb, {{ $item['color'] }} 60%, #141414))"></div>
            @endif
          </div>
          <div class="store-product-body">
            <h3>{{ $item['name'] }}</h3>
            <p class="store-product-price">Rs {{ number_format($item['price']) }} <span>/ m</span></p>
          </div>
        </a>
      @endforeach
    </div>
  </section>
@endif
@endsection
