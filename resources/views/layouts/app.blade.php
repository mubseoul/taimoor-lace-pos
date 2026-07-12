<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', $title ?? 'Taimoor Lace') — Taimoor Lace</title>
  <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
</head>
<body data-page="{{ $page ?? '' }}">
  <div class="app">
    @include('partials.sidebar')
    <div class="main">
      @include('partials.topbar', ['heading' => $topbar ?? ($title ?? '')])
      <main class="content">
        @yield('content')
      </main>
    </div>
  </div>
  @include('partials.app-modals')
  @stack('modals')
  @include('partials.api-config')
  @isset($catalog)
  <script>window.TAIMOOR_CATEGORIES = @json($categories); window.TAIMOOR_CATALOG = @json($catalog);</script>
  @endisset
  <script src="{{ asset('js/api.js') }}"></script>
  <script src="{{ asset('js/data.js') }}"></script>
  <script src="{{ asset('js/app.js') }}"></script>
  <script src="{{ asset('js/pages.js') }}"></script>
  @stack('scripts')
</body>
</html>
