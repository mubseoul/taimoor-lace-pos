<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>POS — Taimoor Lace</title>
  <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
</head>
<body data-page="pos" class="pos-shell">
  <div class="app">
    @include('partials.sidebar')
    @yield('content')
  </div>
  @include('partials.app-modals')
  @stack('modals')
  @include('partials.api-config')
  <script>
    window.TAIMOOR_SYNC = {
      bootstrapUrl: @json(route('sync.bootstrap')),
      pushUrl: @json(route('sync.push')),
      cashierId: @json(session('pos_cashier_id')),
    };
    window.TAIMOOR_CUSTOMERS = @json($customers ?? []);
  </script>
  @isset($catalog)
  <script>window.TAIMOOR_CATEGORIES = @json($categories); window.TAIMOOR_CATALOG = @json($catalog);</script>
  @endisset
  <script src="{{ asset('js/api.js') }}"></script>
  <script src="{{ asset('js/offline-sync.js') }}"></script>
  <script src="{{ asset('js/data.js') }}"></script>
  <script src="{{ asset('js/app.js') }}"></script>
  <script src="{{ asset('js/pages.js') }}"></script>
</body>
</html>
