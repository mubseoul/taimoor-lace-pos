<header class="topbar">
  <button class="menu-btn" id="menu-btn" aria-label="Menu">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
  @if(!empty($heading))
  <h1>{{ $heading }}</h1>
  @endif
  <div class="topbar-right">
    <span class="clock" id="clock"></span>
    <div class="user-chip">
      <div class="avatar">{{ strtoupper(substr($user ?? 'Taimoor', 0, 2)) }}</div>
      <span>{{ explode('—', $user ?? 'Taimoor')[0] }}</span>
    </div>
  </div>
</header>
