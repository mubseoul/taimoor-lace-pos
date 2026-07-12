<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', $settings->shop_name ?? 'Taimoor Lace')</title>
  <link rel="icon" href="{{ asset('images/taimoor-lace-logo.png') }}" type="image/png">
  <link rel="preconnect" href="https://fonts.bunny.net">
  <link href="https://fonts.bunny.net/css?family=cormorant-garamond:600,700|dm-sans:400,500,600,700" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
</head>
<body class="shop-body storefront" data-page="shop">
  <div class="store-promo">Free shipping on orders above Rs 10,000</div>

  <header class="store-header">
    <div class="store-header-inner">
      <a href="{{ route('shop') }}" class="store-brand">
        <img src="{{ asset('images/taimoor-lace-logo.png') }}" alt="{{ $settings->shop_name }}" class="store-logo" width="150" height="44">
      </a>
      <nav class="store-nav">
        <a href="{{ route('shop') }}">Home</a>
        <a href="{{ route('shop') }}#catalog" class="active">All Products</a>
        <a href="{{ route('shop') }}#catalog">Collections</a>
        <a href="{{ route('shop') }}#about">About Us</a>
        <a href="{{ route('shop') }}#contact">Contact</a>
      </nav>
      <div class="store-utilities">
        <button type="button" class="store-icon-btn" id="store-search-toggle" aria-label="Search">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </button>
        <button type="button" class="store-icon-btn" aria-label="Wishlist">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
        </button>
        <button type="button" class="store-icon-btn store-cart-btn" aria-label="Cart">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>
          <span class="store-cart-count">0</span>
        </button>
      </div>
    </div>
  </header>

  <main class="store-main">
    @yield('content')
  </main>

  <section class="store-trust">
    <div class="store-trust-inner">
      <div class="store-trust-item">
        <span class="store-trust-icon">✦</span>
        <div><strong>Premium Quality</strong><span>Finest lace fabrics</span></div>
      </div>
      <div class="store-trust-item">
        <span class="store-trust-icon">◆</span>
        <div><strong>Secure Payments</strong><span>100% secure checkout</span></div>
      </div>
      <div class="store-trust-item">
        <span class="store-trust-icon">▲</span>
        <div><strong>Fast Delivery</strong><span>Across Pakistan</span></div>
      </div>
      <div class="store-trust-item">
        <span class="store-trust-icon">↺</span>
        <div><strong>Easy Returns</strong><span>7 days return policy</span></div>
      </div>
    </div>
  </section>

  <footer class="store-footer" id="contact">
    <div class="store-footer-inner">
      <div class="store-footer-brand">
        <img src="{{ asset('images/taimoor-lace-logo.png') }}" alt="{{ $settings->shop_name }}" class="store-logo store-logo-footer" width="130" height="38">
        <p>Premium lace fabrics — sold by the meter.</p>
      </div>
      <div class="store-footer-contact">
        <h3>Contact</h3>
        @if($settings->address)<p>{{ $settings->address }}</p>@endif
        @if($settings->phone)<p><a href="tel:{{ preg_replace('/\s+/', '', $settings->phone) }}">{{ $settings->phone }}</a></p>@endif
      </div>
    </div>
    <div class="store-footer-bar">&copy; {{ date('Y') }} {{ $settings->shop_name }}</div>
  </footer>

  <script src="{{ asset('js/shop.js') }}"></script>
  @stack('scripts')
</body>
</html>
