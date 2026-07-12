/* Taimoor Lace POS — Application */

const CUR = 'Rs';

let sales = [{ id: 1, items: [], isHeld: false, heldAt: null, customer: null, discount: null }];
let activeSaleId = 1;
let nextSaleId = 2;
let wizard = {};
let posFilterInStock = false;
let customerDirectory = window.TAIMOOR_CUSTOMERS || [];

function getTaxRate() {
  const rate = window.TAIMOOR_SETTINGS?.tax_rate;
  return (rate != null ? Number(rate) : 5) / 100;
}

function newSaleShape(id) {
  return { id, items: [], isHeld: false, heldAt: null, customer: null, discount: null };
}

function getActiveSale() {
  return sales.find(s => s.id === activeSaleId) ?? sales[0];
}

function activeItems() {
  return getActiveSale()?.items ?? [];
}

function saleTotals(items, discount = null) {
  const sub = items.reduce((s, i) => s + i.price * i.qty, 0);
  let disc = 0;
  if (discount?.type === 'percent') disc = sub * (Number(discount.value) / 100);
  else if (discount?.type === 'fixed') disc = Number(discount.value) || 0;
  disc = Math.min(sub, Math.max(0, Math.round(disc)));
  const afterDisc = sub - disc;
  const tax = afterDisc * getTaxRate();
  return {
    sub,
    discount: disc,
    tax,
    total: afterDisc + tax,
    count: items.length,
    meters: items.reduce((s, i) => s + i.qty, 0),
  };
}

function createSale() {
  const sale = newSaleShape(nextSaleId++);
  sales.push(sale);
  return sale;
}

function ensureActiveSale() {
  if (!sales.some(s => !s.isHeld)) createSale();
  if (!sales.some(s => s.id === activeSaleId && !s.isHeld)) {
    activeSaleId = sales.find(s => !s.isHeld)?.id ?? createSale().id;
  }
}

function ensureSingleOpenSale() {
  const open = sales.filter(s => !s.isHeld);
  if (open.length <= 1) return;
  const keep = open.find(s => s.id === activeSaleId) || open[0];
  open.forEach(s => {
    if (s.id === keep.id) return;
    if (s.items.length) {
      s.isHeld = true;
      s.heldAt = s.heldAt || Date.now();
    } else {
      sales = sales.filter(x => x.id !== s.id);
    }
  });
  activeSaleId = keep.id;
}

function startNewSale() {
  activeSaleId = createSale().id;
  syncSaleUI();
  renderCart();
}

function holdCurrentSale() {
  const sale = getActiveSale();
  if (!sale.items.length) {
    toast('Cart is empty', 'error');
    return;
  }
  sale.isHeld = true;
  sale.heldAt = Date.now();
  activeSaleId = createSale().id;
  syncSaleUI();
  renderCart();
  toast('Sale held — tap the hold icon to restore');
}

function resumeSale(id, { fromModal = false } = {}) {
  const sale = sales.find(s => s.id === id);
  if (!sale) return;
  const current = getActiveSale();
  if (current && current.id !== id && !current.isHeld && current.items.length) {
    current.isHeld = true;
    current.heldAt = Date.now();
  }
  sale.isHeld = false;
  sale.heldAt = null;
  activeSaleId = id;
  syncSaleUI();
  renderCart();
  if (fromModal) closeModal('held-sales-modal');
  toast('Sale loaded');
}

function formatHeldTime(ts) {
  if (!ts) return '';
  const mins = Math.floor((Date.now() - ts) / 60000);
  if (mins < 1) return 'Just now';
  if (mins < 60) return `${mins} min ago`;
  const hrs = Math.floor(mins / 60);
  if (hrs < 24) return `${hrs} hr ago`;
  return new Date(ts).toLocaleDateString('en-PK', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
}

function renderHeldSalesUI() {
  const heldSales = sales.filter(s => s.isHeld);
  const badge = $('held-count-badge');
  if (badge) {
    badge.textContent = heldSales.length;
    badge.classList.toggle('is-empty', heldSales.length === 0);
  }

  const list = $('held-pick-list');
  if (!list) return;

  if (!heldSales.length) {
    list.innerHTML = '<p class="held-pick-empty muted">No held sales yet. Use <strong>Hold Sale</strong> (F3) to park a cart for later.</p>';
    return;
  }

  list.innerHTML = heldSales.map(sale => {
    const t = saleTotals(sale.items, sale.discount);
    const customer = sale.customer?.name || 'Walk-in customer';
    const when = formatHeldTime(sale.heldAt);
    return `<div class="held-pick-row">
      <button type="button" class="held-pick-main" data-resume-held="${sale.id}">
        <strong>${customer}</strong>
        <span>${sale.items.length} item${sale.items.length === 1 ? '' : 's'} · ${fmt(t.total)}${when ? ` · ${when}` : ''}</span>
      </button>
      <button type="button" class="held-pick-discard" data-discard-held="${sale.id}" aria-label="Discard held sale">×</button>
    </div>`;
  }).join('');
}

function openHeldSalesModal() {
  renderHeldSalesUI();
  openModal('held-sales-modal');
}

function initHeldSalesModal() {
  $('cart-panel')?.addEventListener('click', e => {
    if (!e.target.closest('#open-held-sales')) return;
    e.preventDefault();
    e.stopPropagation();
    openHeldSalesModal();
  });

  $('held-pick-list')?.addEventListener('click', e => {
    const resumeBtn = e.target.closest('[data-resume-held]');
    if (resumeBtn) {
      e.preventDefault();
      resumeSale(parseInt(resumeBtn.dataset.resumeHeld, 10), { fromModal: true });
      return;
    }
    const discardBtn = e.target.closest('[data-discard-held]');
    if (discardBtn) {
      e.preventDefault();
      discardHeldSale(parseInt(discardBtn.dataset.discardHeld, 10));
    }
  });
}

function discardHeldSale(id) {
  sales = sales.filter(s => s.id !== id);
  if (!sales.length) {
    sales = [newSaleShape(nextSaleId++)];
  }
  ensureActiveSale();
  syncSaleUI();
  renderCart();
  renderHeldSalesUI();
  toast('Held sale discarded');
}

function removeSale(id) {
  sales = sales.filter(s => s.id !== id);
  if (!sales.length) {
    sales = [newSaleShape(nextSaleId++)];
    activeSaleId = sales[0].id;
  } else {
    ensureActiveSale();
  }
  syncSaleUI();
  renderCart();
}

function updateCustomerBox() {
  const sale = getActiveSale();
  const c = sale?.customer;
  if ($('customer-box-name')) $('customer-box-name').textContent = c?.name || 'Walk-in Customer';
  if ($('customer-box-sub')) $('customer-box-sub').textContent = c?.phone || (c?.name ? 'Customer selected' : 'Add customer details');
}

function syncSaleUI() {
  ensureSingleOpenSale();
  renderHeldSalesUI();
}

/* ── Helpers ── */
const $ = id => document.getElementById(id);
const fmt = n => `${CUR} ${n.toLocaleString('en-PK', { maximumFractionDigits: 0 })}`;
const fmtM = m => `${m.toFixed(1)} m`;

function toast() {}

function stockBadge(s) {
  if (s <= 10) return '<span class="badge badge-low">Low</span>';
  if (s <= 20) return '<span class="badge badge-warn">OK</span>';
  return '<span class="badge badge-ok">In Stock</span>';
}

function swatch(color, label) {
  return `<div class="tile-img ph" style="background:${color}" title="${label}"></div>`;
}

function imgBox(color, label, cls = 'tile-img') {
  return `<div class="${cls} ph" style="background:${color}" aria-label="${label}"></div>`;
}

function renderChips(container, attr, active) {
  if (!container) return;
  const all = attr === 'category' ? 'All' : 'all';
  const allLabel = container.dataset.allLabel || 'All';
  container.innerHTML = [
    `<button type="button" class="chip${active === all ? ' active' : ''}" data-${attr}="${all}">${allLabel}</button>`,
    ...CATEGORIES.map(c =>
      `<button type="button" class="chip${active === c ? ' active' : ''}" data-${attr}="${c}">${c}</button>`
    ),
  ].join('');
}

/* ── Shell ── */
function initShell() {
  const page = document.body.dataset.page;
  document.querySelectorAll('.nav-item[data-nav]').forEach(el => {
    if (el.dataset.nav === page) el.classList.add('active');
  });

  const btn = $('menu-btn');
  const sidebar = $('sidebar');
  const overlay = $('overlay');
  if (btn && sidebar) {
    const toggle = open => {
      sidebar.classList.toggle('open', open);
      overlay?.classList.toggle('open', open);
      btn.setAttribute('aria-expanded', String(open));
    };
    btn.addEventListener('click', () => toggle(!sidebar.classList.contains('open')));
    overlay?.addEventListener('click', () => toggle(false));
    sidebar.querySelectorAll('.nav-item').forEach(l => l.addEventListener('click', () => toggle(false)));
  }

  const clock = $('clock');
  if (clock) {
    const tick = () => {
      clock.textContent = new Date().toLocaleTimeString('en-PK', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    };
    tick();
    setInterval(tick, 1000);
  }
}

/* ── Modals ── */
function openModal(id) {
  const m = $(id);
  if (!m) return;
  m.classList.add('open');
  m.setAttribute('aria-hidden', 'false');
  m.querySelector('input, button, select')?.focus();
}

function closeModal(id) {
  const m = $(id);
  if (!m) return;
  m.classList.remove('open');
  m.setAttribute('aria-hidden', 'true');
}

function initModals() {
  document.querySelectorAll('[data-open]').forEach(btn => {
    btn.addEventListener('click', () => openModal(btn.dataset.open));
  });
  document.querySelectorAll('[data-close]').forEach(btn => {
    btn.addEventListener('click', () => closeModal(btn.dataset.close));
  });
  document.querySelectorAll('.modal-bg').forEach(bg => {
    bg.addEventListener('click', e => { if (e.target === bg) closeModal(bg.id); });
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.querySelectorAll('.modal-bg.open').forEach(m => closeModal(m.id));
  });
}

/* ── Login ── */
function initLogin() {
  const form = $('login-form');
  if (!form) return;
  const pins = form.querySelectorAll('.pin-row input');
  pins.forEach((inp, i) => {
    inp.addEventListener('input', () => {
      if (inp.value.length === 1 && pins[i + 1]) pins[i + 1].focus();
    });
    inp.addEventListener('keydown', e => {
      if (e.key === 'Backspace' && !inp.value && pins[i - 1]) pins[i - 1].focus();
    });
  });
  form.addEventListener('submit', e => {
    const pin = [...pins].map(i => i.value).join('');
    if (pin.length !== 4) {
      e.preventDefault();
      pins[0]?.focus();
      return;
    }
    const hidden = $('pin-hidden');
    if (hidden) hidden.value = pin;
  });
}

/* ── Chip filters ── */
function bindChips(container, onChange) {
  if (!container || container.dataset.bound) return;
  container.dataset.bound = '1';
  container.addEventListener('click', e => {
    const chip = e.target.closest('.chip');
    if (!chip) return;
    container.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
    chip.classList.add('active');
    const key = chip.dataset.category || chip.dataset.filter || 'all';
    onChange(key);
  });
}

/* ── Cart ── */
function cartTotals() {
  return saleTotals(activeItems(), getActiveSale()?.discount);
}

function cartItemTitle(item) {
  return item.isCustom ? item.mainName : `${item.mainName} — ${item.colorName}`;
}

function cartItemMeta(item) {
  return item.isCustom ? 'Custom item' : `SKU: ${item.sku} · ${item.width}`;
}

function addCustomToCart({ name, price, qty = 1 }) {
  const items = activeItems();
  items.push({
    id: `custom-${crypto.randomUUID()}`,
    isCustom: true,
    mainName: name,
    colorName: '',
    sku: 'CUSTOM',
    width: '—',
    color: '#C5A059',
    price: Math.round(price),
    qty: Math.max(0.5, qty),
    stock: null,
  });
  renderCart();
  toast(`Added ${name}`);
}

const CUSTOM_ITEM_SUGGESTIONS = [
  { name: 'Hemming', price: 200 },
  { name: 'Cutting fee', price: 150 },
  { name: 'Alteration', price: 500 },
  { name: 'Lining', price: 400 },
  { name: 'Beading work', price: 800 },
  { name: 'Rush order', price: 300 },
  { name: 'Delivery', price: 200 },
  { name: 'Matching thread', price: 100 },
  { name: 'Misc lace' },
  { name: 'Other service' },
];

function renderCustomItemSuggestions() {
  const wrap = $('custom-item-suggestions');
  if (!wrap) return;
  wrap.innerHTML = CUSTOM_ITEM_SUGGESTIONS.map(s => {
    const price = s.price != null ? ` data-price="${s.price}"` : '';
    const meta = s.price != null ? ` · Rs ${s.price}` : '';
    return `<button type="button" class="custom-suggest-chip" data-name="${s.name}"${price} title="${s.name}${meta}">${s.name}</button>`;
  }).join('');
}

function applyCustomItemSuggestion(name, price) {
  const nameEl = $('custom-item-name');
  const priceEl = $('custom-item-price');
  if (nameEl) nameEl.value = name;
  if (priceEl && price != null) priceEl.value = String(price);
  document.querySelectorAll('.custom-suggest-chip').forEach(chip => {
    chip.classList.toggle('active', chip.dataset.name === name);
  });
  (price != null ? priceEl : nameEl)?.focus();
}

function openCustomItemModal() {
  renderCustomItemSuggestions();
  if ($('custom-item-name')) $('custom-item-name').value = '';
  if ($('custom-item-price')) $('custom-item-price').value = '';
  if ($('custom-item-qty')) $('custom-item-qty').value = '1';
  document.querySelectorAll('.custom-suggest-chip').forEach(c => c.classList.remove('active'));
  openModal('custom-item-modal');
  setTimeout(() => $('custom-item-name')?.focus(), 100);
}

function initCustomItemModal() {
  renderCustomItemSuggestions();
  $('add-custom-item')?.addEventListener('click', openCustomItemModal);
  $('custom-item-suggestions')?.addEventListener('click', e => {
    const chip = e.target.closest('.custom-suggest-chip');
    if (!chip) return;
    const price = chip.dataset.price ? parseFloat(chip.dataset.price) : null;
    applyCustomItemSuggestion(chip.dataset.name, price);
  });
  $('custom-item-name')?.addEventListener('input', () => {
    const val = $('custom-item-name')?.value.trim();
    document.querySelectorAll('.custom-suggest-chip').forEach(chip => {
      chip.classList.toggle('active', chip.dataset.name === val);
    });
  });
  $('custom-item-add')?.addEventListener('click', () => {
    const name = $('custom-item-name')?.value.trim();
    const price = parseFloat($('custom-item-price')?.value) || 0;
    const qty = parseFloat($('custom-item-qty')?.value) || 1;
    if (!name) { toast('Enter a description', 'error'); return; }
    if (price <= 0) { toast('Enter a price', 'error'); return; }
    if (qty < 0.5) { toast('Minimum 0.5 m', 'error'); return; }
    addCustomToCart({ name, price, qty });
    closeModal('custom-item-modal');
  });
  $('custom-item-modal')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && e.target.matches('input')) {
      e.preventDefault();
      $('custom-item-add')?.click();
    }
  });
}

function addToCart(skuId, meters = 1) {
  const p = getSku(skuId);
  if (!p) {
    toast('Product not found', 'error');
    return;
  }
  const items = activeItems();
  const existing = items.find(c => c.id === skuId);
  const nextQty = (existing?.qty || 0) + meters;
  if (nextQty > p.stock) {
    toast(`Only ${p.stock.toFixed(1)} m in stock for ${p.sku}`, 'error');
    return;
  }
  if (existing) existing.qty += meters;
  else items.push({ ...p, qty: meters });
  renderCart();
  toast(`Added ${p.path}`);
}

function removeCartItem(id, { animate = false } = {}) {
  const row = document.querySelector(`.cart-item-swipe[data-swipe-id="${CSS.escape(id)}"]`);
  const content = row?.querySelector('.cart-item-swipe-content');
  if (animate && content) {
    content.classList.add('is-removing');
    content.style.transform = 'translateX(-110%)';
    setTimeout(() => {
      getActiveSale().items = activeItems().filter(c => c.id !== id);
      renderCart();
    }, 220);
    return;
  }
  getActiveSale().items = activeItems().filter(c => c.id !== id);
  renderCart();
}

function initCartSwipe(list) {
  const REVEAL = 92;
  const DELETE_AT = 68;
  let openRow = null;

  function closeOpen() {
    if (!openRow) return;
    const content = openRow.querySelector('.cart-item-swipe-content');
    if (content) {
      content.classList.remove('is-open', 'is-swiping');
      content.style.transform = '';
    }
    openRow.classList.remove('is-open');
    openRow = null;
  }

  list.querySelectorAll('.cart-item-swipe').forEach(row => {
    const content = row.querySelector('.cart-item-swipe-content');
    const id = row.dataset.swipeId;
    if (!content) return;

    let startX = 0;
    let startY = 0;
    let baseOffset = 0;
    let tracking = false;
    let locked = null;

    function readOffset() {
      const m = content.style.transform.match(/translateX\((-?\d+\.?\d*)px\)/);
      return m ? parseFloat(m[1]) : 0;
    }

    function setOffset(x, { animate = false } = {}) {
      const clamped = Math.min(0, Math.max(-REVEAL, x));
      content.classList.toggle('is-open', animate || clamped <= -DELETE_AT * 0.45);
      content.style.transform = clamped ? `translateX(${clamped}px)` : '';
      if (clamped <= -DELETE_AT * 0.45 && clamped) openRow = row;
      else if (openRow === row && !clamped) openRow = null;
    }

    function onPointerDown(e) {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      if (e.target.closest('button:not(.cart-item-swipe-delete)')) return;
      startX = e.clientX;
      startY = e.clientY;
      baseOffset = row === openRow ? readOffset() : 0;
      if (openRow && openRow !== row) closeOpen();
      tracking = true;
      locked = null;
      content.classList.add('is-swiping');
      content.setPointerCapture(e.pointerId);
    }

    function onPointerMove(e) {
      if (!tracking) return;
      const dx = e.clientX - startX;
      const dy = e.clientY - startY;
      if (locked === null && (Math.abs(dx) > 8 || Math.abs(dy) > 8)) {
        locked = Math.abs(dx) > Math.abs(dy) ? 'x' : 'y';
      }
      if (locked === 'y') return;
      e.preventDefault();
      setOffset(baseOffset + dx);
    }

    function onPointerEnd(e) {
      if (!tracking) return;
      tracking = false;
      content.classList.remove('is-swiping');
      try { content.releasePointerCapture(e.pointerId); } catch (_) { /* noop */ }

      if (locked === 'y') return;

      const offset = readOffset();
      if (offset <= -DELETE_AT) {
        removeCartItem(id, { animate: true });
        if (openRow === row) openRow = null;
        return;
      }
      if (offset <= -REVEAL * 0.35) {
        setOffset(-REVEAL, { animate: true });
        openRow = row;
        row.classList.add('is-open');
        return;
      }
      setOffset(0, { animate: true });
      row.classList.remove('is-open');
      if (openRow === row) openRow = null;
    }

    content.addEventListener('pointerdown', onPointerDown);
    content.addEventListener('pointermove', onPointerMove);
    content.addEventListener('pointerup', onPointerEnd);
    content.addEventListener('pointercancel', onPointerEnd);
  });

  list.querySelectorAll('[data-swipe-delete]').forEach(btn => {
    btn.addEventListener('click', () => removeCartItem(btn.dataset.swipeDelete, { animate: true }));
  });

  list.addEventListener('pointerdown', e => {
    if (!e.target.closest('.cart-item-swipe')) closeOpen();
  }, true);
}

function renderCart() {
  const items = activeItems();
  const empty = $('cart-empty');
  const list = $('cart-list');
  const t = cartTotals();
  if ($('cart-count')) $('cart-count').textContent = items.length;
  syncSaleUI();

  if (!list) return;
  if (!items.length) {
    if (empty) empty.style.display = '';
    list.innerHTML = '';
    updateSummary();
    return;
  }
  if (empty) empty.style.display = 'none';

  list.innerHTML = items.map(item => `
    <div class="cart-item-swipe${item.isCustom ? ' cart-item-custom' : ''}" data-swipe-id="${item.id}">
      <button type="button" class="cart-item-swipe-delete" data-swipe-delete="${item.id}" aria-label="Remove item">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6h14zM10 11v6M14 11v6"/></svg>
        <span>Remove</span>
      </button>
      <div class="cart-item-rich cart-item-swipe-content">
        <div class="cart-item-thumb${item.isCustom ? ' cart-item-thumb-custom' : ''}" style="background:${item.color}">${item.isCustom ? '<span>+</span>' : ''}</div>
        <div class="cart-item-body">
          <div class="cart-item-head">
            <div class="cart-item-name">${cartItemTitle(item)}${item.isCustom ? ' <span class="cart-custom-badge">Custom</span>' : ''}</div>
            <button type="button" class="cart-item-remove" data-remove="${item.id}" aria-label="Remove">×</button>
          </div>
          <div class="cart-item-meta">
            <span class="cart-item-sku">${cartItemMeta(item)}</span>
            <span class="cart-item-unit-price">${fmt(item.price)}${item.isCustom ? '' : '/m'}</span>
          </div>
          <div class="cart-item-actions">
            <div class="qty-pill">
              <button type="button" data-qty="${item.id}" data-d="-0.5">−</button>
              <span>${fmtM(item.qty)}</span>
              <button type="button" data-qty="${item.id}" data-d="0.5">+</button>
            </div>
            <div class="cart-item-line-total">${fmt(item.price * item.qty)}</div>
          </div>
        </div>
      </div>
    </div>
  `).join('');

  initCartSwipe(list);

  list.querySelectorAll('[data-qty]').forEach(btn => {
    btn.addEventListener('click', () => {
      const item = activeItems().find(c => c.id === btn.dataset.qty);
      if (!item) return;
      const next = item.qty + parseFloat(btn.dataset.d);
      if (item.isCustom) {
        item.qty = Math.max(0.5, next);
      } else {
        if (next > item.stock) {
          toast(`Only ${item.stock.toFixed(1)} m in stock`, 'error');
          return;
        }
        item.qty = Math.max(0.5, next);
      }
      if (item.qty <= 0) getActiveSale().items = activeItems().filter(c => c.id !== item.id);
      renderCart();
    });
  });
  list.querySelectorAll('[data-remove]').forEach(btn => {
    btn.addEventListener('click', () => removeCartItem(btn.dataset.remove, { animate: true }));
  });
  updateSummary();
  updateCustomerBox();
  persistPosState();
}

function updateSummary() {
  const t = cartTotals();
  if ($('sum-sub')) $('sum-sub').textContent = fmt(t.sub);
  if ($('sum-discount')) {
    const btn = $('add-discount');
    if (t.discount > 0) {
      $('sum-discount').textContent = `− ${fmt(t.discount)}`;
      btn?.classList.add('has-discount');
      btn?.setAttribute('aria-label', `Discount ${fmt(t.discount)}. Tap to edit`);
    } else {
      $('sum-discount').textContent = 'Add';
      btn?.classList.remove('has-discount');
      btn?.setAttribute('aria-label', 'Add discount');
    }
  }
  if ($('sum-tax')) $('sum-tax').textContent = fmt(t.tax);
  if ($('sum-total')) $('sum-total').textContent = fmt(t.total);
}

function updateSteps() {
  const hasCart = activeItems().length > 0;
  $('step-search')?.classList.toggle('done', hasCart);
  $('step-search')?.classList.toggle('active', !hasCart);
  $('step-cart')?.classList.toggle('active', hasCart);
  $('step-cart')?.classList.toggle('done', false);
  $('step-pay')?.classList.toggle('active', false);
}

function initDiscountModal() {
  $('discount-apply')?.addEventListener('click', () => {
    const type = $('discount-type')?.value || 'fixed';
    const value = parseFloat($('discount-value')?.value) || 0;
    if (value <= 0) { toast('Enter a discount value', 'error'); return; }
    getActiveSale().discount = { type, value };
    closeModal('discount-modal');
    renderCart();
    toast('Discount applied');
  });
  $('discount-clear')?.addEventListener('click', () => {
    getActiveSale().discount = null;
    closeModal('discount-modal');
    renderCart();
    toast('Discount removed');
  });
}

function openDiscountModal() {
  const d = getActiveSale()?.discount;
  if ($('discount-type')) $('discount-type').value = d?.type || 'fixed';
  if ($('discount-value')) $('discount-value').value = d?.value || '';
  openModal('discount-modal');
}

function renderCustomerPickList(q = '') {
  const list = $('customer-pick-list');
  if (!list) return;
  const term = q.trim().toLowerCase();
  const rows = customerDirectory.filter(c => {
    if (!term) return true;
    return c.name.toLowerCase().includes(term) || (c.phone || '').includes(term);
  });
  list.innerHTML = rows.map(c => `
    <button type="button" class="customer-pick-row" data-id="${c.id}" data-name="${c.name}" data-phone="${c.phone || ''}">
      <strong>${c.name}</strong>
      <span class="muted">${c.phone || 'No phone'}</span>
    </button>
  `).join('') || '<p class="muted">No customers found.</p>';
  list.querySelectorAll('.customer-pick-row').forEach(btn => {
    btn.addEventListener('click', () => {
      selectCustomer({ id: Number(btn.dataset.id), name: btn.dataset.name, phone: btn.dataset.phone || '' });
      closeModal('customer-modal');
    });
  });
}

function selectCustomer(customer) {
  getActiveSale().customer = customer || null;
  renderCart();
}

function openCustomerModal() {
  renderCustomerPickList($('customer-search')?.value || '');
  openModal('customer-modal');
}

function initCustomerModal() {
  $('customer-search')?.addEventListener('input', e => renderCustomerPickList(e.target.value));
  $('customer-walkin')?.addEventListener('click', () => {
    selectCustomer(null);
    closeModal('customer-modal');
    toast('Walk-in customer');
  });
  $('customer-save-new')?.addEventListener('click', async () => {
    const name = $('new-customer-name')?.value.trim();
    const phone = $('new-customer-phone')?.value.trim() || '';
    if (!name) { toast('Enter customer name', 'error'); return; }
    try {
      const customer = await TaimoorApi.post(window.TAIMOOR_API.customersStore, { name, phone });
      customerDirectory.push(customer);
      selectCustomer({ id: customer.id, name: customer.name, phone: customer.phone || '' });
      closeModal('customer-modal');
      toast('Customer added');
    } catch (err) {
      toast(err.message, 'error');
    }
  });
}

function initScanModal() {
  $('search-scan')?.addEventListener('click', () => {
    if ($('scan-input')) $('scan-input').value = '';
    openModal('scan-modal');
    setTimeout(() => $('scan-input')?.focus(), 100);
  });
  $('scan-submit')?.addEventListener('click', submitScan);
  $('scan-input')?.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); submitScan(); }
  });
}

function submitScan() {
  const code = $('scan-input')?.value.trim();
  if (!code) { toast('Enter a SKU', 'error'); return; }
  const match = allSkus.find(s => s.sku.toLowerCase() === code.toLowerCase());
  if (!match) { toast('SKU not found', 'error'); return; }
  addToCart(match.id);
  closeModal('scan-modal');
}

function initCartActions() {
  $('clear-cart')?.addEventListener('click', () => {
    const sale = getActiveSale();
    sale.items = [];
    sale.discount = null;
    renderCart();
    toast('Cart cleared');
  });
  $('hold-order')?.addEventListener('click', holdCurrentSale);
  $('add-discount')?.addEventListener('click', openDiscountModal);
  $('customer-box')?.addEventListener('click', openCustomerModal);
  $('customer-box')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openCustomerModal(); }
  });
  initDiscountModal();
  initCustomItemModal();
  initHeldSalesModal();
  renderHeldSalesUI();
  syncSaleUI();
  initCustomerModal();
  initScanModal();
  $('pay-btn')?.addEventListener('click', openCheckout);
  initCheckoutModal();

  document.addEventListener('keydown', e => {
    if (e.target.matches('input, textarea, select')) return;
    if (e.key === 'F2') { e.preventDefault(); openCheckout(); }
    if (e.key === 'F3') { e.preventDefault(); $('hold-order')?.click(); }
    if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
      e.preventDefault();
      $('pos-search')?.focus();
    }
  });
}

/* ── Checkout flow ── */
let checkoutState = { step: 1, saleId: null, items: [], totals: null, cash: 0, name: '', phone: '', receiptNo: 0 };

function initCheckoutModal() {
  $('checkout-next')?.addEventListener('click', checkoutNext);
  $('checkout-back')?.addEventListener('click', checkoutBack);
  $('checkout-cash')?.addEventListener('input', updateCheckoutChange);
  $('checkout-exact-cash')?.addEventListener('click', fillExactCash);
  $('checkout-print')?.addEventListener('click', printReceipt);
  $('checkout-whatsapp')?.addEventListener('click', sendCheckoutWhatsApp);
}

function openCheckout() {
  const items = activeItems();
  if (!items.length) { toast('Add items first', 'error'); return; }
  const customer = getActiveSale()?.customer;
  checkoutState = {
    step: 1,
    saleId: activeSaleId,
    items: [...items],
    totals: cartTotals(),
    cash: 0,
    name: customer?.name || '',
    phone: customer?.phone || '',
    customerId: customer?.id || null,
    receiptNo: 1000 + Math.floor(Math.random() * 9000),
  };
  renderCheckoutStep();
  openModal('checkout-modal');
}

function checkoutNext() {
  if (checkoutState.step === 1) {
    checkoutState.step = 2;
    const due = checkoutState.totals.total;
    if ($('checkout-due')) $('checkout-due').textContent = fmt(due);
    if ($('checkout-cash')) { $('checkout-cash').value = ''; setTimeout(() => $('checkout-cash')?.focus(), 100); }
    if ($('checkout-name')) $('checkout-name').value = checkoutState.name || '';
    if ($('checkout-phone')) $('checkout-phone').value = checkoutState.phone || '';
    updateCheckoutChange();
    renderCheckoutStep();
    return;
  }
  if (checkoutState.step === 2) {
    const due = checkoutState.totals.total;
    const got = parseFloat($('checkout-cash')?.value) || 0;
    if (got < due) { toast('Not enough cash', 'error'); return; }
    checkoutState.cash = got;
    checkoutState.name = $('checkout-name')?.value.trim() || '';
    checkoutState.phone = $('checkout-phone')?.value.trim() || '';
    checkoutState.customerId = getActiveSale()?.customer?.id || checkoutState.customerId || null;
    checkoutState.step = 3;
    renderCheckoutStep();
    void completeCheckoutSale();
    return;
  }
  finishCheckout();
}

async function completeCheckoutSale() {
  await recordCompletedSale();
  removeSale(checkoutState.saleId);
  ensureActiveSale();
  renderCheckoutReceipt();
  renderCheckoutStep();
  toast('Payment complete');
}

function checkoutBack() {
  if (checkoutState.step === 2) {
    checkoutState.step = 1;
    renderCheckoutStep();
  }
}

function finishCheckout() {
  closeModal('checkout-modal');
  checkoutState = { step: 1, saleId: null, items: [], totals: null, cash: 0, name: '', phone: '', receiptNo: 0 };
}

function updateCheckoutChange() {
  const due = checkoutState.totals?.total || cartTotals().total;
  const got = parseFloat($('checkout-cash')?.value) || 0;
  if ($('checkout-change')) $('checkout-change').textContent = fmt(Math.max(0, got - due));
}

function fillExactCash() {
  const due = checkoutState.totals?.total || cartTotals().total;
  const input = $('checkout-cash');
  if (!input) return;
  input.value = String(due);
  updateCheckoutChange();
  input.focus();
}

function renderCheckoutStep() {
  const { step, items, totals } = checkoutState;
  const titles = ['Order Preview', 'Cash Payment', 'Sale Complete'];
  const subs = ['Review items before payment', 'Cash only · optional customer details', 'Print or send invoice to customer'];

  if ($('checkout-title')) $('checkout-title').textContent = titles[step - 1];
  if ($('checkout-sub')) $('checkout-sub').textContent = subs[step - 1];

  document.querySelectorAll('.checkout-step').forEach(el => {
    const n = parseInt(el.dataset.step, 10);
    el.classList.toggle('on', n === step);
    el.classList.toggle('done', n < step);
  });

  $('checkout-panel-preview')?.classList.toggle('hidden', step !== 1);
  $('checkout-panel-payment')?.classList.toggle('hidden', step !== 2);
  $('checkout-panel-complete')?.classList.toggle('hidden', step !== 3);

  if (step === 1 && totals) {
    const list = $('checkout-preview-list');
    if (list) {
      list.innerHTML = items.map(i => `
        <div class="checkout-preview-item${i.isCustom ? ' checkout-preview-custom' : ''}">
          <div class="checkout-preview-thumb${i.isCustom ? ' checkout-preview-thumb-custom' : ''}" style="background:${i.color}">${i.isCustom ? '+' : ''}</div>
          <div class="checkout-preview-info">
            <strong>${cartItemTitle(i)}</strong>
            <span>${i.isCustom ? 'Custom' : i.sku} · ${fmtM(i.qty)}${i.isCustom ? '' : ` · ${i.width}`}</span>
          </div>
          <div class="checkout-preview-amt">${fmt(i.price * i.qty)}</div>
        </div>
      `).join('');
    }
    const totEl = $('checkout-preview-totals');
    if (totEl) {
      const discRow = totals.discount > 0
        ? `<div class="sum-row"><span>Discount</span><span>− ${fmt(totals.discount)}</span></div>`
        : '';
      const taxPct = Math.round(getTaxRate() * 100);
      totEl.innerHTML = `
        <div class="sum-row"><span>Subtotal</span><span>${fmt(totals.sub)}</span></div>
        ${discRow}
        <div class="sum-row"><span>Tax (${taxPct}%)</span><span>${fmt(totals.tax)}</span></div>
        <div class="sum-row sum-total"><span>Total</span><span>${fmt(totals.total)}</span></div>
      `;
    }
  }

  if ($('checkout-receipt-no')) $('checkout-receipt-no').textContent = receiptNoLabel(checkoutState.receiptNo);

  const back = $('checkout-back');
  const cancel = $('checkout-cancel');
  const next = $('checkout-next');
  const foot = $('checkout-foot');
  if (back) back.hidden = step !== 2;
  if (cancel) cancel.hidden = step === 3;
  if (foot) foot.classList.toggle('checkout-foot-complete', step === 3);
  if (next) {
    next.textContent = step === 1 ? 'Continue to Payment' : step === 2 ? 'Confirm Payment' : 'New Sale';
    next.hidden = false;
  }

  const waBtn = $('checkout-whatsapp');
  if (waBtn) {
    const hasPhone = !!waPhone(checkoutState.phone);
    waBtn.classList.toggle('hidden', step !== 3 || !hasPhone);
  }
}

function renderCheckoutReceipt() {
  const el = $('checkout-receipt');
  if (!el) return;
  el.innerHTML = buildReceiptMarkup();
}

function receiptNoLabel(receiptNo) {
  const raw = String(receiptNo || '');
  return raw.startsWith('#') ? raw : `#${raw}`;
}

function buildReceiptMarkup() {
  const { items, totals, cash, name, phone, receiptNo } = checkoutState;
  if (!totals) return '';

  const settings = window.TAIMOOR_SETTINGS || {};
  const change = Math.max(0, cash - totals.total);
  const taxPct = Math.round(getTaxRate() * 100);
  const shopLines = [
    settings.shop_name || 'Taimoor Lace',
    settings.address,
    settings.phone,
  ].filter(Boolean);

  const customerLine = name || phone
    ? `<div class="receipt-line"><span>Customer</span><span>${[name, phone].filter(Boolean).join(' · ')}</span></div>`
    : '';
  const discLine = totals.discount > 0
    ? `<div class="receipt-line"><span>Discount</span><span>− ${fmt(totals.discount)}</span></div>`
    : '';

  const itemRows = items.map(i => `
    <tr class="receipt-item-row">
      <td class="receipt-item-name">
        ${cartItemTitle(i)}
        <small>${i.isCustom ? 'Custom' : i.sku} × ${fmtM(i.qty)}</small>
      </td>
      <td class="receipt-item-amt">${fmt(i.price * i.qty)}</td>
    </tr>
  `).join('');

  const shopMeta = shopLines.map((line, idx) => {
    if (idx === 0) return `<div class="receipt-shop">${line}</div>`;
    return `<div class="receipt-meta">${line}</div>`;
  }).join('');

  return `
    <div class="receipt-head">
      ${shopMeta}
      <div class="receipt-meta">Receipt ${receiptNoLabel(receiptNo)}</div>
      <div class="receipt-meta">${new Date().toLocaleString('en-PK')}</div>
    </div>
    <div class="receipt-divider"></div>
    ${customerLine}
    <table class="receipt-items" cellspacing="0" cellpadding="0">
      <tbody>${itemRows}</tbody>
    </table>
    <div class="receipt-divider"></div>
    <div class="receipt-line"><span>Subtotal</span><span>${fmt(totals.sub)}</span></div>
    ${discLine}
    <div class="receipt-line"><span>Tax (${taxPct}%)</span><span>${fmt(totals.tax)}</span></div>
    <div class="receipt-line receipt-total"><strong>Total</strong><strong>${fmt(totals.total)}</strong></div>
    <div class="receipt-line"><span>Cash</span><span>${fmt(cash)}</span></div>
    <div class="receipt-line"><span>Change</span><span>${fmt(change)}</span></div>
    <div class="receipt-divider"></div>
    <p class="receipt-thanks">Thank you for shopping!</p>
  `;
}

function printReceipt() {
  const markup = buildReceiptMarkup();
  if (!markup) return;

  const receiptNo = receiptNoLabel(checkoutState.receiptNo);
  const html = `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Receipt ${receiptNo}</title>
  <style>
    @page { size: 80mm auto; margin: 4mm; }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 0;
      color: #000;
      background: #fff;
      font: 12px/1.45 "Courier New", Courier, monospace;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    .receipt { width: 72mm; max-width: 72mm; margin: 0 auto; }
    .receipt-head { text-align: center; margin-bottom: 8px; }
    .receipt-shop { font-size: 14px; font-weight: 700; margin-bottom: 4px; }
    .receipt-meta { font-size: 11px; margin-bottom: 2px; }
    .receipt-divider { border-top: 1px dashed #000; margin: 8px 0; }
    .receipt-line {
      display: flex;
      justify-content: space-between;
      gap: 8px;
      margin: 3px 0;
    }
    .receipt-items { width: 100%; border-collapse: collapse; margin: 4px 0; }
    .receipt-item-row td { vertical-align: top; padding: 4px 0; }
    .receipt-item-name { width: 100%; padding-right: 8px; word-break: break-word; }
    .receipt-item-name small { display: block; font-size: 10px; margin-top: 1px; }
    .receipt-item-amt { white-space: nowrap; text-align: right; }
    .receipt-total { font-size: 13px; font-weight: 700; margin-top: 4px; padding-top: 4px; border-top: 1px dashed #000; }
    .receipt-thanks { text-align: center; font-size: 11px; margin: 8px 0 0; }
  </style>
</head>
<body>
  <div class="receipt">${markup}</div>
</body>
</html>`;

  let frame = document.getElementById('receipt-print-frame');
  if (!frame) {
    frame = document.createElement('iframe');
    frame.id = 'receipt-print-frame';
    frame.setAttribute('aria-hidden', 'true');
    frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none';
    document.body.appendChild(frame);
  }

  const win = frame.contentWindow;
  const doc = frame.contentDocument || win?.document;
  if (!doc || !win) {
    const popup = window.open('', '_blank', 'noopener,noreferrer,width=360,height=640');
    if (!popup) return;
    popup.document.open();
    popup.document.write(`${html}<script>window.onload=function(){window.focus();window.print();};<\/script>`);
    popup.document.close();
    return;
  }

  doc.open();
  doc.write(html);
  doc.close();
  win.focus();
  setTimeout(() => win.print(), 200);
}

function waPhone(raw) {
  const d = raw.replace(/\D/g, '');
  if (!d) return '';
  if (d.startsWith('92')) return d;
  if (d.startsWith('0')) return '92' + d.slice(1);
  return '92' + d;
}

function buildInvoiceText() {
  const { items, totals, cash, name, phone, receiptNo } = checkoutState;
  if (!totals) return '';
  const change = Math.max(0, cash - totals.total);
  const lines = [
    '*Taimoor Lace — Invoice*',
    `Receipt ${receiptNoLabel(receiptNo)}`,
    new Date().toLocaleString('en-PK'),
    '',
  ];
  if (name) lines.push(`Customer: ${name}`);
  if (phone) lines.push(`Phone: ${phone}`);
  if (name || phone) lines.push('');
  lines.push('*Items*');
  items.forEach(i => {
    lines.push(`• ${cartItemTitle(i)}`);
    lines.push(`  ${i.isCustom ? 'Custom' : i.sku} × ${fmtM(i.qty)} — ${fmt(i.price * i.qty)}`);
  });
  lines.push('');
  lines.push(`Subtotal: ${fmt(totals.sub)}`);
  if (totals.discount > 0) lines.push(`Discount: − ${fmt(totals.discount)}`);
  lines.push(`Tax (${Math.round(getTaxRate() * 100)}%): ${fmt(totals.tax)}`);
  lines.push(`*Total: ${fmt(totals.total)}*`);
  lines.push(`Cash: ${fmt(cash)}`);
  lines.push(`Change: ${fmt(change)}`);
  lines.push('');
  lines.push('Thank you for shopping with Taimoor Lace!');
  return lines.join('\n');
}

function sendCheckoutWhatsApp() {
  const num = waPhone(checkoutState.phone);
  if (!num) return;
  const text = encodeURIComponent(buildInvoiceText());
  window.open(`https://wa.me/${num}?text=${text}`, '_blank');
  toast('Invoice opened in WhatsApp');
}

function initCalculator() {
  let expr = '0';
  let fresh = true;

  const display = () => {
    const el = $('calc-display');
    if (el) el.textContent = expr || '0';
  };

  const sanitize = s => s.replace(/[^0-9+\-*/.]/g, '');

  const evaluate = () => {
    const safe = sanitize(expr);
    if (!safe) { expr = '0'; fresh = true; return; }
    try {
      const val = Function('"use strict"; return (' + safe + ')')();
      if (!Number.isFinite(val)) { expr = 'Error'; fresh = true; return; }
      expr = String(Math.round(val * 10000) / 10000);
      fresh = true;
    } catch {
      expr = 'Error';
      fresh = true;
    }
  };

  const append = ch => {
    if (expr === 'Error') { expr = '0'; fresh = true; }
    if (fresh && /[0-9.]/.test(ch)) {
      expr = ch === '.' ? '0.' : ch;
      fresh = false;
      display();
      return;
    }
    fresh = false;
    const tail = expr.split(/[-+*/]/).pop() || '';
    if (ch === '.' && tail.includes('.')) return;
    if (/[-+*/]/.test(ch)) {
      const last = expr.slice(-1);
      if (/[-+*/]/.test(last)) expr = expr.slice(0, -1) + ch;
      else expr += ch;
      display();
      return;
    }
    if (expr === '0' && ch !== '.') expr = ch;
    else expr += ch;
    display();
  };

  const handleKey = key => {
    if (key === 'C') { expr = '0'; fresh = true; display(); return; }
    if (key === 'back') {
      if (fresh || expr.length <= 1) { expr = '0'; fresh = true; }
      else expr = expr.slice(0, -1);
      display();
      return;
    }
    if (key === '=') { evaluate(); display(); return; }
    append(key);
  };

  $('open-calculator')?.addEventListener('click', () => {
    expr = '0';
    fresh = true;
    display();
    openModal('calculator-modal');
  });

  $('calc-keys')?.addEventListener('click', e => {
    const btn = e.target.closest('[data-calc]');
    if (!btn) return;
    handleKey(btn.dataset.calc);
  });

  $('calculator-modal')?.addEventListener('keydown', e => {
    if (!$('calculator-modal')?.classList.contains('open')) return;
    const map = {
      Enter: '=', '=': '=', Backspace: 'back', Escape: 'C',
      '+': '+', '-': '-', '*': '*', '/': '/', '.': '.',
    };
    if (map[e.key] != null) {
      e.preventDefault();
      handleKey(map[e.key]);
      return;
    }
    if (/^[0-9]$/.test(e.key)) {
      e.preventDefault();
      handleKey(e.key);
    }
  });
}

function initFullscreen() {
  const btn = $('fullscreen-btn');
  if (!btn) return;

  const sync = () => {
    const on = !!(document.fullscreenElement || document.webkitFullscreenElement);
    document.body.classList.toggle('pos-fullscreen', on);
    if (on) {
      $('sidebar')?.classList.remove('open');
      $('overlay')?.classList.remove('open');
    }
    btn.setAttribute('aria-pressed', String(on));
    btn.setAttribute('aria-label', on ? 'Exit fullscreen' : 'Enter fullscreen');
    btn.querySelector('.fs-enter')?.classList.toggle('hidden', on);
    btn.querySelector('.fs-exit')?.classList.toggle('hidden', !on);
  };

  btn.addEventListener('click', () => {
    const el = document.documentElement;
    const active = document.fullscreenElement || document.webkitFullscreenElement;
    if (active) {
      (document.exitFullscreen || document.webkitExitFullscreen)?.call(document);
      return;
    }
    const req = el.requestFullscreen?.bind(el) || el.webkitRequestFullscreen?.bind(el);
    if (req) req().catch?.(() => {});
  });

  document.addEventListener('fullscreenchange', sync);
  document.addEventListener('webkitfullscreenchange', sync);
  sync();
}

/* ── POS ── */
function initPOS() {
  const grid = $('product-grid');
  if (!grid) return;

  const PAGE_SIZE = 12;
  let cat = 'All';
  let page = 0;
  let hi = 0;
  let results = [];

  const search = $('pos-search');
  const drop = $('search-drop');

  const filterByCat = category =>
    allSkus.filter(p => category === 'All' || p.category === category);

  const filterSkus = (q, category) => {
    const terms = q.trim().toLowerCase().split(/\s+/).filter(Boolean);
    return allSkus.filter(p => {
      if (category !== 'All' && p.category !== category) return false;
      if (!terms.length) return true;
      const hay = [p.mainName, p.colorName, p.sku, p.width, p.category].join(' ').toLowerCase();
      return terms.every(t => hay.includes(t));
    });
  };

  const getDisplayList = () => {
    const q = search?.value.trim() || '';
    let list = q ? filterSkus(q, cat) : filterByCat(cat);
    if (posFilterInStock) list = list.filter(p => p.stock > 0);
    return list;
  };

  const updatePagination = total => {
    const start = total ? page * PAGE_SIZE + 1 : 0;
    const end = Math.min((page + 1) * PAGE_SIZE, total);
    if ($('page-info')) $('page-info').textContent = `Showing ${start} – ${end} of ${total} products`;
    if ($('page-prev')) $('page-prev').disabled = page <= 0;
    if ($('page-next')) $('page-next').disabled = (page + 1) * PAGE_SIZE >= total;
  };

  const renderGrid = () => {
    const list = getDisplayList();
    const slice = list.slice(page * PAGE_SIZE, (page + 1) * PAGE_SIZE);
    updatePagination(list.length);

    if (!slice.length) {
      grid.innerHTML = '<div class="empty" style="grid-column:1/-1">No products found.</div>';
      return;
    }

    grid.innerHTML = slice.map(p => `
      <button type="button" class="prod-card" data-sku="${p.id}">
        <div class="prod-card-img" style="background:linear-gradient(145deg, ${p.color}, ${p.color}dd)"></div>
        <div class="prod-card-meta">${p.colorName} · ${p.width}</div>
        <div class="prod-card-name">${p.mainName}</div>
        <div class="prod-card-price">${fmt(p.price)}/m</div>
      </button>
    `).join('');

    grid.querySelectorAll('[data-sku]').forEach(btn => {
      btn.addEventListener('click', () => addToCart(btn.dataset.sku));
    });
  };

  const renderDrop = q => {
    if (!drop) return;
    const term = q.trim();
    results = filterSkus(term, 'All');
    hi = 0;
    search?.setAttribute('aria-expanded', term ? 'true' : 'false');

    const clearBtn = $('pos-search-clear');
    if (clearBtn) clearBtn.hidden = !term;

    if (!term) {
      drop.classList.remove('open');
      drop.innerHTML = '';
      return;
    }

    if (!results.length) {
      drop.innerHTML = `
        <div class="search-drop-empty">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <strong>No products found</strong>
          <span>Try another name, SKU, or width</span>
        </div>`;
      drop.classList.add('open');
      return;
    }

    const shown = results.slice(0, 8);
    const more = results.length > shown.length
      ? `<div class="search-drop-more">+ ${results.length - shown.length} more — keep typing to narrow</div>`
      : '';

    drop.innerHTML = `
      <div class="search-drop-head">
        <span>${results.length} result${results.length === 1 ? '' : 's'}</span>
        <span class="search-drop-hint">↑↓ · Enter to add</span>
      </div>
      ${shown.map((p, i) => `
        <button type="button" class="search-hit${i === 0 ? ' on' : ''}" data-sku="${p.id}">
          <div class="search-hit-swatch" style="background:linear-gradient(145deg, ${p.color}, ${p.color}dd)" aria-hidden="true"></div>
          <div class="search-hit-body">
            <div class="search-hit-name">${p.mainName}</div>
            <div class="search-hit-meta">${p.colorName} · ${p.width} · ${p.sku}</div>
          </div>
          <div class="search-hit-side">
            <div class="search-hit-price">${fmt(p.price)}<small>/m</small></div>
            <div class="search-hit-stock">${p.stock.toFixed(1)} m</div>
          </div>
        </button>
      `).join('')}
      ${more}
    `;
    drop.classList.add('open');
    drop.querySelectorAll('.search-hit').forEach(btn => {
      btn.addEventListener('click', () => {
        addToCart(btn.dataset.sku);
        if (search) search.value = '';
        renderDrop('');
        page = 0;
        renderGrid();
      });
    });
  };

  const clearSearch = () => {
    if (!search) return;
    search.value = '';
    renderDrop('');
    page = 0;
    renderGrid();
    search.focus();
  };

  $('pos-search-clear')?.addEventListener('click', clearSearch);

  search?.addEventListener('input', () => {
    page = 0;
    renderDrop(search.value);
    renderGrid();
  });

  search?.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      clearSearch();
      return;
    }
    if (e.key === 'Enter' && results.length) {
      e.preventDefault();
      addToCart(results[hi].id);
      search.value = '';
      renderDrop('');
      page = 0;
      renderGrid();
    } else if (e.key === 'ArrowDown' && results.length) {
      e.preventDefault();
      hi = Math.min(hi + 1, results.length - 1);
      drop?.querySelectorAll('.search-hit').forEach((el, i) => el.classList.toggle('on', i === hi));
    } else if (e.key === 'ArrowUp' && results.length) {
      e.preventDefault();
      hi = Math.max(hi - 1, 0);
      drop?.querySelectorAll('.search-hit').forEach((el, i) => el.classList.toggle('on', i === hi));
    }
  });

  $('page-prev')?.addEventListener('click', () => { if (page > 0) { page--; renderGrid(); } });
  $('page-next')?.addEventListener('click', () => {
    const total = getDisplayList().length;
    if ((page + 1) * PAGE_SIZE < total) { page++; renderGrid(); }
  });

  $('pos-filter-stock')?.addEventListener('click', () => {
    posFilterInStock = !posFilterInStock;
    $('pos-filter-stock')?.setAttribute('aria-pressed', String(posFilterInStock));
    $('pos-filter-stock')?.classList.toggle('active', posFilterInStock);
    page = 0;
    renderGrid();
  });

  document.addEventListener('click', e => {
    if (!e.target.closest('.pos-search-wrap')) drop?.classList.remove('open');
  });

  const chips = $('category-filters');
  if (chips) {
    renderChips(chips, 'category', cat);
    bindChips(chips, val => {
      cat = val;
      page = 0;
      renderGrid();
    });
  }

  renderGrid();
  renderCart();
  initCalculator();
  initFullscreen();

  window.onCatalogSynced = () => renderGrid();
}

function persistPosState() {
  window.PosOffline?.savePosState({ sales, activeSaleId, nextSaleId });
}

function updateSyncBanner(status) {
  const wrap = $('sync-status');
  const label = $('sync-label');
  if (!wrap || !label) return;
  wrap.className = `sync-status sync-${status.mode}`;
  if (status.syncing) label.textContent = 'Syncing…';
  else if (status.error) label.textContent = 'Sync issue';
  else if (!status.online) label.textContent = status.pending ? `Offline · ${status.pending} pending` : 'Offline';
  else if (status.pending) label.textContent = `${status.pending} to sync`;
  else label.textContent = 'Online';
}

function initSyncUI() {
  $('sync-status')?.addEventListener('click', () => window.PosOffline?.sync());
}

async function recordCompletedSale() {
  if (!window.PosOffline) return;
  const payload = PosOffline.buildSaleFromCheckout(checkoutState);
  await PosOffline.queueSale(payload);
  await PosOffline.sync();
}

async function initPosOffline() {
  if (!window.PosOffline || document.body.dataset.page !== 'pos') return;

  await PosOffline.init();

  if (!navigator.onLine) {
    const cached = await PosOffline.getCatalog();
    if (cached?.catalog) {
      window.TAIMOOR_CATEGORIES = cached.categories;
      window.TAIMOOR_CATALOG = cached.catalog;
      rebuildSkus();
    }
  } else if (window.TAIMOOR_CATALOG) {
    await PosOffline.saveCatalog(window.TAIMOOR_CATEGORIES, window.TAIMOOR_CATALOG);
  }

  const saved = await PosOffline.loadPosState();
  if (saved?.sales?.length) {
    sales = saved.sales;
    activeSaleId = saved.activeSaleId ?? sales[0].id;
    nextSaleId = saved.nextSaleId ?? (Math.max(...sales.map(s => s.id)) + 1);
    ensureActiveSale();
    ensureSingleOpenSale();
  }

  PosOffline.onStatusChange(updateSyncBanner);
  initSyncUI();
}

/* ── Products page ── */
const CATALOG_PAGE_SIZE = 3;

function initProducts() {
  const tree = $('catalog-tree');
  const chips = $('product-filters');
  const pagination = $('catalog-pagination');
  if (chips) renderChips(chips, 'filter', 'all');
  if (!tree) return;

  let filter = 'all';
  let page = 1;

  const filteredCatalog = () => CATALOG.filter(main => filter === 'all' || main.category === filter);

  const renderCatalogPagination = (items, currentPage) => {
    if (!pagination) return;
    const total = items.length;
    const totalPages = Math.max(1, Math.ceil(total / CATALOG_PAGE_SIZE));

    if (totalPages <= 1) {
      pagination.hidden = true;
      return;
    }

    pagination.hidden = false;
    const start = (currentPage - 1) * CATALOG_PAGE_SIZE + 1;
    const end = Math.min(currentPage * CATALOG_PAGE_SIZE, total);

    const pages = [];
    for (let p = Math.max(1, currentPage - 2); p <= Math.min(totalPages, currentPage + 2); p++) {
      pages.push(p);
    }

    pagination.innerHTML = `
      <span class="list-page-info">Showing ${start}–${end} of ${total} products</span>
      <div class="page-btns">
        <button type="button" class="page-btn" data-catalog-page="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''} aria-label="Previous page">‹</button>
        ${pages.map(p => `
          <button type="button" class="page-btn page-btn-num${p === currentPage ? ' active' : ''}"
            data-catalog-page="${p}" ${p === currentPage ? 'aria-current="page"' : ''} aria-label="Page ${p}">${p}</button>
        `).join('')}
        <button type="button" class="page-btn" data-catalog-page="${currentPage + 1}" ${currentPage >= totalPages ? 'disabled' : ''} aria-label="Next page">›</button>
      </div>
    `;

    pagination.querySelectorAll('[data-catalog-page]').forEach(btn => {
      btn.addEventListener('click', () => {
        const next = Number(btn.dataset.catalogPage);
        if (Number.isNaN(next) || next < 1 || next > totalPages || next === page) return;
        page = next;
        draw();
        tree.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });
  };

  const draw = () => {
    const items = filteredCatalog();
    const totalPages = Math.max(1, Math.ceil(items.length / CATALOG_PAGE_SIZE));
    if (page > totalPages) page = totalPages;

    const slice = items.slice((page - 1) * CATALOG_PAGE_SIZE, page * CATALOG_PAGE_SIZE);

    tree.innerHTML = slice.map(main => {
      const rows = main.variations.flatMap(v =>
        v.items.map(item => `
          <tr data-cat="${main.category}">
            <td><div class="thumb" style="background:${v.color}"></div></td>
            <td>${item.sku}</td>
            <td>${main.name}</td>
            <td>${v.label}</td>
            <td>${item.width}</td>
            <td>${fmt(item.price)}</td>
            <td>${item.stock.toFixed(1)} m</td>
            <td>${stockBadge(item.stock)}</td>
          </tr>`)
      ).join('');
      return `
        <div class="catalog-block open" data-cat="${main.category}">
          <div class="catalog-head">
            <div class="thumb" style="background:${main.color}"></div>
            <h3>${main.name} <span class="muted" style="font-weight:500;font-size:0.875rem">— ${main.category}</span></h3>
            <span class="badge badge-neutral">${main.variations.length} colors</span>
          </div>
          <div class="catalog-body">
            <div class="table-wrap"><table>
              <thead><tr><th></th><th>SKU</th><th>Product</th><th>Color</th><th>Width</th><th>Price/m</th><th>Stock</th><th>Status</th></tr></thead>
              <tbody>${rows}</tbody>
            </table></div>
          </div>
        </div>`;
    }).join('');

    tree.querySelectorAll('.catalog-head').forEach(h => {
      h.addEventListener('click', () => h.parentElement.classList.toggle('open'));
    });

    renderCatalogPagination(items, page);
  };

  draw();

  if (chips) {
    bindChips(chips, val => {
      filter = val;
      page = 1;
      draw();
    });
  }
}

/* ── Product wizard ── */
const WIZ_STEPS = [
  { t: 'Category', h: 'Pick a lace category' },
  { t: 'Product', h: 'Name your product line' },
  { t: 'Color', h: 'Add a color variation' },
  { t: 'Details', h: 'SKU, width & price per meter' },
  { t: 'Review', h: 'Confirm and save' },
];

function resetWizard() {
  wizard = { step: 1, category: '', name: '', color: '', sku: '', width: '', pattern: '', price: '', stock: '' };
}

function renderWizard() {
  const body = $('wizard-body');
  const bar = $('wizard-bar');
  const sub = $('wizard-sub');
  const back = $('wizard-back');
  const next = $('wizard-next');
  if (!body) return;

  const s = wizard.step;
  if (bar) {
    bar.innerHTML = WIZ_STEPS.map((w, i) => `
      <div class="wiz-step${i + 1 === s ? ' on' : ''}${i + 1 < s ? ' done' : ''}">
        <span class="wiz-num">${i + 1 < s ? '✓' : i + 1}</span>${w.t}
      </div>`).join('');
  }
  if (sub) sub.textContent = `Step ${s}: ${WIZ_STEPS[s - 1].t}`;

  if (s === 1) {
    body.innerHTML = `
      <p class="muted">${WIZ_STEPS[0].h}</p>
      <div class="cat-grid">${CATEGORIES.map(c =>
        `<button type="button" class="cat-btn${wizard.category === c ? ' on' : ''}" data-cat="${c}">${c}</button>`
      ).join('')}</div>
      <div class="flex gap-1 mt-2">
        <input type="text" id="new-cat" placeholder="New category…" style="flex:1;padding:0.75rem 1rem;border:1.5px solid var(--border);border-radius:var(--r)">
        <button type="button" class="btn btn-outline btn-sm" id="add-cat">+ Add</button>
      </div>`;
    body.querySelectorAll('[data-cat]').forEach(b => b.addEventListener('click', () => { wizard.category = b.dataset.cat; renderWizard(); }));
    $('add-cat')?.addEventListener('click', () => {
      const n = $('new-cat')?.value.trim();
      if (!n) return toast('Enter a name');
      if (CATEGORIES.includes(n)) return toast('Already exists');
      CATEGORIES.push(n);
      wizard.category = n;
      renderWizard();
      toast(`Category "${n}" added`);
    });
  } else if (s === 2) {
    body.innerHTML = `
      <p class="muted">${WIZ_STEPS[1].h}</p>
      <div class="field"><label>Main product name</label><input type="text" id="w-name" value="${wizard.name}" placeholder="Guipure Floral Lace"></div>
      <p class="hint">Category: <strong>${wizard.category}</strong></p>`;
  } else if (s === 3) {
    body.innerHTML = `
      <p class="muted">${WIZ_STEPS[2].h}</p>
      <div class="field"><label>Color / variation</label><input type="text" id="w-color" value="${wizard.color}" placeholder="White, Navy…"></div>
      <div class="color-picks">${['White','Black','Ivory','Navy','Blush','Red','Gold'].map(c =>
        `<button type="button" class="chip" data-color="${c}">${c}</button>`
      ).join('')}</div>`;
    body.querySelectorAll('[data-color]').forEach(b => b.addEventListener('click', () => { wizard.color = b.dataset.color; renderWizard(); }));
  } else if (s === 4) {
    body.innerHTML = `
      <p class="muted">${WIZ_STEPS[3].h}</p>
      <div class="field-row">
        <div class="field"><label>SKU</label><input type="text" id="w-sku" value="${wizard.sku}" placeholder="GL-WF-15"></div>
        <div class="field"><label>Width</label><input type="text" id="w-width" value="${wizard.width}" placeholder="15 cm"></div>
      </div>
      <div class="field-row">
        <div class="field"><label>Price / meter</label><input type="number" id="w-price" value="${wizard.price}" min="0"></div>
        <div class="field"><label>Stock (meters)</label><input type="number" id="w-stock" value="${wizard.stock}" step="0.1" min="0"></div>
      </div>
      <div class="field"><label>Pattern code</label><input type="text" id="w-pattern" value="${wizard.pattern}" placeholder="Optional"></div>`;
  } else {
    body.innerHTML = `
      <p class="muted">${WIZ_STEPS[4].h}</p>
      <div class="card review">
        <div class="review-row"><span>Category</span><strong>${wizard.category}</strong></div>
        <div class="review-row"><span>Product</span><strong>${wizard.name}</strong></div>
        <div class="review-row"><span>Color</span><strong>${wizard.color}</strong></div>
        <div class="review-row"><span>SKU</span><strong>${wizard.sku}</strong></div>
        <div class="review-row"><span>Width</span><strong>${wizard.width}</strong></div>
        <div class="review-row"><span>Price</span><strong>${fmt(parseFloat(wizard.price) || 0)}/m</strong></div>
        <div class="review-row"><span>Stock</span><strong>${wizard.stock || 0} m</strong></div>
      </div>`;
  }

  if (back) back.style.visibility = s === 1 ? 'hidden' : 'visible';
  if (next) next.textContent = s === 5 ? 'Save Product' : 'Next →';
}

function collectWizard() {
  wizard.name = $('w-name')?.value.trim() || wizard.name;
  wizard.color = $('w-color')?.value.trim() || wizard.color;
  wizard.sku = $('w-sku')?.value.trim() || wizard.sku;
  wizard.width = $('w-width')?.value.trim() || wizard.width;
  wizard.pattern = $('w-pattern')?.value.trim() || wizard.pattern;
  wizard.price = $('w-price')?.value || wizard.price;
  wizard.stock = $('w-stock')?.value || wizard.stock;
}

function validateWizard() {
  collectWizard();
  if (wizard.step === 1 && !wizard.category) { toast('Pick a category'); return false; }
  if (wizard.step === 2 && !wizard.name) { toast('Enter product name'); return false; }
  if (wizard.step === 3 && !wizard.color) { toast('Enter a color'); return false; }
  if (wizard.step === 4 && (!wizard.sku || !wizard.width || !wizard.price)) { toast('SKU, width & price required'); return false; }
  return true;
}

function saveWizard() {
  collectWizard();
  TaimoorApi.post(window.TAIMOOR_API.catalogStore, {
    category: wizard.category,
    name: wizard.name,
    color: wizard.color,
    sku: wizard.sku,
    width: wizard.width,
    pattern: wizard.pattern,
    price: parseInt(wizard.price, 10) || 0,
    stock: parseFloat(wizard.stock) || 0,
  }).then(data => {
    TaimoorApi.applyCatalog(data);
    initProducts();
    closeModal('wizard-modal');
    toast('Product saved to catalog');
  }).catch(err => toast(err.message, 'error'));
}

function initWizard() {
  document.body.addEventListener('click', e => {
    if (e.target.closest('[data-wizard]')) {
      resetWizard();
      renderWizard();
      openModal('wizard-modal');
    }
  });
  $('wizard-back')?.addEventListener('click', () => {
    collectWizard();
    if (wizard.step > 1) { wizard.step--; renderWizard(); }
  });
  $('wizard-next')?.addEventListener('click', () => {
    if (!validateWizard()) return;
    if (wizard.step < 5) { wizard.step++; renderWizard(); }
    else saveWizard();
  });
}

/* ── Boot ── */
document.addEventListener('DOMContentLoaded', async () => {
  initShell();
  initModals();
  initLogin();
  await initPosOffline();
  initPOS();
  initProducts();
  initWizard();
  initCartActions();
  if (window.Pages) Pages.init(document.body.dataset.page);
});

window.$ = $;
window.openModal = openModal;
window.closeModal = closeModal;
window.toast = toast;
