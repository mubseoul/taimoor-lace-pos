<div class="pos-main">
  <header class="pos-header">
    <button class="menu-btn menu-btn-light" id="menu-btn" aria-label="Menu">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <h1 class="pos-header-title">New Sale</h1>

    <div class="pos-search-wrap">
      <div class="pos-search-row">
        <button type="button" class="pos-calc-btn" id="open-calculator" aria-label="Calculator" title="Calculator">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><rect x="8" y="10" width="2" height="2" rx="0.25" fill="currentColor" stroke="none"/><rect x="11" y="10" width="2" height="2" rx="0.25" fill="currentColor" stroke="none"/><rect x="14" y="10" width="2" height="2" rx="0.25" fill="currentColor" stroke="none"/><rect x="8" y="13" width="2" height="2" rx="0.25" fill="currentColor" stroke="none"/><rect x="11" y="13" width="2" height="2" rx="0.25" fill="currentColor" stroke="none"/><rect x="14" y="13" width="2" height="2" rx="0.25" fill="currentColor" stroke="none"/><rect x="8" y="16" width="2" height="2" rx="0.25" fill="currentColor" stroke="none"/><rect x="11" y="16" width="2" height="2" rx="0.25" fill="currentColor" stroke="none"/><rect x="14" y="16" width="2" height="2" rx="0.25" fill="currentColor" stroke="none"/></svg>
        </button>
        <div class="pos-search-bar">
          <svg class="pos-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="search" id="pos-search" placeholder="Search name, SKU, or scan…" autocomplete="off" aria-autocomplete="list" aria-controls="search-drop" aria-expanded="false">
          <button type="button" class="pos-search-clear" id="pos-search-clear" aria-label="Clear search" hidden>×</button>
          <kbd class="search-kbd">⌘ K</kbd>
        </div>
      </div>
      <div class="search-drop" id="search-drop"></div>
    </div>

    <div class="pos-header-actions">
      <div class="sync-status sync-online" id="sync-status" title="Connection status — click to sync">
        <span class="sync-dot"></span>
        <span class="sync-label" id="sync-label">Online</span>
      </div>
      <button type="button" class="icon-btn" id="fullscreen-btn" aria-label="Enter fullscreen" aria-pressed="false">
        <svg class="fs-enter" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
        <svg class="fs-exit hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" y1="10" x2="21" y2="3"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
      </button>
    </div>
  </header>

  <div class="pos-body">
    <div class="pos-toolbar">
      <div class="chips chips-pos" id="category-filters" data-all-label="All Products"></div>
      <div class="pos-toolbar-right">
        <button type="button" class="btn-filter" id="pos-filter-stock" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg> In stock only</button>
      </div>
    </div>

    <div class="product-grid prod-grid" id="product-grid"></div>

    <footer class="pos-footer">
      <button type="button" class="btn-scan-footer" id="search-scan">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2M21 17v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2"/><line x1="7" y1="12" x2="17" y2="12"/></svg>
        Scan Barcode
      </button>
      <div class="pos-pagination">
        <span id="page-info">Showing 1 – 12 of 0 products</span>
        <div class="page-btns">
          <button type="button" class="page-btn" id="page-prev" disabled aria-label="Previous">‹</button>
          <button type="button" class="page-btn" id="page-next" aria-label="Next">›</button>
        </div>
      </div>
    </footer>
  </div>
</div>

<!-- Cart panel -->
<aside class="cart-panel cart-rich" id="cart-panel">
  <div class="cart-head">
    <h2>Cart (<span id="cart-count">0</span>)</h2>
    <div class="cart-head-actions">
      <button type="button" class="cart-icon-btn cart-icon-btn-held" id="open-held-sales" aria-label="Held sales" title="Held sales">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="8" rx="1"/><path d="M7 11v8a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-8"/><line x1="12" y1="11" x2="12" y2="17"/></svg>
        <span class="cart-icon-badge" id="held-count-badge">0</span>
      </button>
      <button type="button" class="cart-icon-btn cart-icon-btn-danger" id="clear-cart" aria-label="Clear cart" title="Clear cart">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6h14zM10 11v6M14 11v6"/></svg>
      </button>
    </div>
  </div>

  <div class="customer-box" id="customer-box" role="button" tabindex="0">
    <div class="customer-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
    <div class="customer-info">
      <strong id="customer-box-name">Walk-in Customer</strong>
      <span id="customer-box-sub">Add customer details</span>
    </div>
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
  </div>

  <button type="button" class="cart-custom-add" id="add-custom-item">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Add custom item
  </button>

  <div class="cart-items-scroll">
    <div class="cart-empty" id="cart-empty">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>
      <p>No items yet</p>
      <span class="muted">Tap a product or add a custom item</span>
    </div>
    <div class="cart-items" id="cart-list"></div>
  </div>

  <div class="cart-checkout-block">
    <div class="cart-sum cart-sum-rich">
      <div class="sum-row"><span>Subtotal</span><span id="sum-sub">Rs 0</span></div>
      <div class="sum-row sum-row-discount">
        <span>Discount</span>
        <button type="button" class="cart-discount-btn" id="add-discount" aria-label="Add discount">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
          <span id="sum-discount">Add</span>
        </button>
      </div>
      <div class="sum-row"><span>Tax</span><span id="sum-tax">Rs 0</span></div>
      <div class="sum-row sum-total"><span>Total</span><span id="sum-total">Rs 0</span></div>
    </div>

    <div class="cart-foot cart-foot-rich">
      <button type="button" class="btn-checkout" id="pay-btn">Checkout <kbd>F2</kbd></button>
      <button type="button" class="btn-hold" id="hold-order">Hold Sale <kbd>F3</kbd></button>
    </div>
  </div>
</aside>
