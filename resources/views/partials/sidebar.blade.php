<aside class="sidebar" id="sidebar">
  <div class="brand">
    <h1>TAIMOOR</h1>
    <span>LACE POS</span>
  </div>
  <nav class="nav">
    @php
      $items = [
        ['route' => 'dashboard', 'page' => 'dashboard', 'label' => 'Dashboard', 'icon' => '<path d="M3 9.5L12 3l9 6.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1V9.5z"/>'],
        ['route' => 'pos', 'page' => 'pos', 'label' => 'Sales', 'icon' => '<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/>'],
        ['route' => 'products', 'page' => 'products', 'label' => 'Products', 'icon' => '<path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>'],
        ['route' => 'customers', 'page' => 'customers', 'label' => 'Customers', 'icon' => '<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>'],
        ['route' => 'sales', 'page' => 'sales', 'label' => 'Sales History', 'icon' => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>'],
        ['route' => 'inventory', 'page' => 'inventory', 'label' => 'Inventory', 'icon' => '<polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/>'],
        ['route' => 'reports', 'page' => 'reports', 'label' => 'Reports', 'icon' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>'],
        ['route' => 'settings', 'page' => 'settings', 'label' => 'Settings', 'icon' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/>'],
      ];
    @endphp
    @foreach ($items as $item)
      <a href="{{ route($item['route']) }}"
         class="nav-item{{ ($page ?? '') === $item['page'] ? ' active' : '' }}"
         data-nav="{{ $item['page'] }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">{!! $item['icon'] !!}</svg>
        {{ $item['label'] }}
      </a>
    @endforeach
  </nav>
  <form id="logout-form" action="{{ route('logout') }}" method="POST" class="sidebar-user-form">
    @csrf
    <button type="submit" class="sidebar-user">
      <div class="sidebar-user-avatar">{{ strtoupper(substr($user ?? 'Taimoor', 0, 2)) }}</div>
      <div class="sidebar-user-info">
        <strong>{{ explode('—', $user ?? 'Taimoor')[0] }}</strong>
        <span>Admin · Logout</span>
      </div>
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
    </button>
  </form>
</aside>
<div class="overlay" id="overlay"></div>
