@extends('layouts.shop')

@section('title', 'All Products — ' . $settings->shop_name)

@section('content')
<section class="store-hero" id="about">
  <div class="store-hero-copy">
    <h1>All Products</h1>
    <p>Explore our complete collection of premium lace fabrics.</p>
  </div>
  <div class="store-hero-media">
    <img src="{{ asset('images/samples/chantilly-blush.jpg') }}" alt="Premium lace fabric">
  </div>
</section>

<section class="store-catalog" id="catalog">
  <aside class="store-filters">
    <div class="store-filters-head">
      <h2>Filters</h2>
      <a href="{{ route('shop') }}" class="store-clear-link">Clear Filters</a>
    </div>

    <form method="get" action="{{ route('shop') }}" id="store-filter-form">
      @if($filters['q'])
        <input type="hidden" name="q" value="{{ $filters['q'] }}">
      @endif
      @if($filters['sort'] !== 'featured')
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
      @endif

      <details class="store-filter-group" open>
        <summary>Categories</summary>
        <ul class="store-filter-list">
          @foreach($facets['categories'] as $cat)
            <li>
              <label class="store-check">
                <input type="checkbox" name="categories[]" value="{{ $cat['name'] }}"
                  @checked(in_array($cat['name'], $filters['categories'], true))>
                <span>{{ $cat['name'] }} Lace</span>
                <em>({{ $cat['count'] }})</em>
              </label>
            </li>
          @endforeach
        </ul>
      </details>

      <details class="store-filter-group" open>
        <summary>Color</summary>
        <div class="store-color-swatches">
          @foreach($facets['colors'] as $color)
            <label class="store-color-swatch" title="{{ $color['label'] }} ({{ $color['count'] }})">
              <input type="checkbox" name="colors[]" value="{{ $color['hex'] }}"
                @checked(in_array(strtoupper($color['hex']), array_map('strtoupper', $filters['colors']), true))>
              <span style="background: {{ $color['hex'] }}"></span>
            </label>
          @endforeach
        </div>
      </details>

      <details class="store-filter-group" open>
        <summary>Size / Width</summary>
        <ul class="store-filter-list">
          @foreach($facets['widths'] as $width)
            <li>
              <label class="store-check">
                <input type="checkbox" name="widths[]" value="{{ $width['width'] }}"
                  @checked(in_array($width['width'], $filters['widths'], true))>
                <span>{{ $width['width'] }}</span>
                <em>({{ $width['count'] }})</em>
              </label>
            </li>
          @endforeach
        </ul>
      </details>

      <button type="submit" class="store-apply-btn">Apply Filters</button>
    </form>
  </aside>

  <div class="store-results">
    <div class="store-toolbar">
      <p class="store-showing">
        @if($filteredTotal)
          Showing {{ $showingFrom }}–{{ $showingTo }} of {{ $filteredTotal }} products
        @else
          No products found
        @endif
      </p>
      <div class="store-toolbar-actions">
        <form method="get" action="{{ route('shop') }}" class="store-sort-form">
          @foreach($filters['categories'] as $cat)
            <input type="hidden" name="categories[]" value="{{ $cat }}">
          @endforeach
          @foreach($filters['colors'] as $color)
            <input type="hidden" name="colors[]" value="{{ $color }}">
          @endforeach
          @foreach($filters['widths'] as $width)
            <input type="hidden" name="widths[]" value="{{ $width }}">
          @endforeach
          @if($filters['q'])
            <input type="hidden" name="q" value="{{ $filters['q'] }}">
          @endif
          <label class="store-sort-label">
            Sort by:
            <select name="sort" onchange="this.form.submit()">
              <option value="featured" @selected($filters['sort'] === 'featured')>Featured</option>
              <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Price: Low to High</option>
              <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Price: High to Low</option>
              <option value="name" @selected($filters['sort'] === 'name')>Name</option>
            </select>
          </label>
        </form>
        <div class="store-view-toggle" role="group" aria-label="View mode">
          <button type="button" class="active" data-view="grid" aria-label="Grid view">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
          </button>
          <button type="button" data-view="list" aria-label="List view">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
          </button>
        </div>
      </div>
    </div>

    <form method="get" action="{{ route('shop') }}" class="store-search-bar" id="store-search-bar">
      @foreach($filters['categories'] as $cat)
        <input type="hidden" name="categories[]" value="{{ $cat }}">
      @endforeach
      @foreach($filters['colors'] as $color)
        <input type="hidden" name="colors[]" value="{{ $color }}">
      @endforeach
      @foreach($filters['widths'] as $width)
        <input type="hidden" name="widths[]" value="{{ $width }}">
      @endforeach
      @if($filters['sort'] !== 'featured')
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
      @endif
      <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search lace fabrics…" id="store-search-input">
      <button type="submit">Search</button>
    </form>

    @if($products->count())
      <div class="store-grid" id="store-product-grid">
        @foreach($products as $product)
          <article class="store-product">
            <div class="store-product-media">
              @if($product['image'])
                <img src="{{ $product['image'] }}" alt="{{ $product['name'] }}" loading="lazy">
              @else
                <div class="store-product-fallback" style="background: linear-gradient(135deg, {{ $product['color'] }}, color-mix(in srgb, {{ $product['color'] }} 60%, #0F172A))"></div>
              @endif
              <button type="button" class="store-wishlist" aria-label="Add to wishlist">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
              </button>
            </div>
            <div class="store-product-body">
              <h3>{{ $product['name'] }}</h3>
              <p class="store-product-price">Rs {{ number_format($product['price']) }} <span>/ m</span></p>
              <div class="store-product-foot">
                <span class="store-product-width">Width: {{ $product['width'] }}</span>
                <span class="store-stock-badge {{ $product['in_stock'] ? 'in' : 'out' }}">
                  {{ $product['in_stock'] ? 'In Stock' : 'Out of Stock' }}
                </span>
              </div>
            </div>
          </article>
        @endforeach
      </div>

      @if($products->hasPages())
        <nav class="store-pagination" aria-label="Product pagination">
          @if($products->onFirstPage())
            <span class="store-page-btn disabled">Previous</span>
          @else
            <a href="{{ $products->previousPageUrl() }}" class="store-page-btn">Previous</a>
          @endif
          <span class="store-page-info">Page {{ $products->currentPage() }} of {{ $products->lastPage() }}</span>
          @if($products->hasMorePages())
            <a href="{{ $products->nextPageUrl() }}" class="store-page-btn">Next</a>
          @else
            <span class="store-page-btn disabled">Next</span>
          @endif
        </nav>
      @endif
    @else
      <div class="store-empty">
        <p>No products match your filters.</p>
        <a href="{{ route('shop') }}" class="store-apply-btn">Clear all filters</a>
      </div>
    @endif
  </div>
</section>
@endsection
