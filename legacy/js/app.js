/* Taimoor Lace POS — Application */

const TAX = 0.05;
const CUR = 'Rs';

let cart = [];
let held = [];
let wizard = {};

/* ── Helpers ── */
const $ = id => document.getElementById(id);
const fmt = n => `${CUR} ${n.toLocaleString('en-PK', { maximumFractionDigits: 0 })}`;
const fmtM = m => `${m.toFixed(1)} m`;

function toast() { /* notifications disabled */ }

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
    e.preventDefault();
    window.location.href = 'pos.html';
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
  const sub = cart.reduce((s, i) => s + i.price * i.qty, 0);
  const tax = sub * TAX;
  return { sub, tax, total: sub + tax, count: cart.reduce((s, i) => s + 1, 0), meters: cart.reduce((s, i) => s + i.qty, 0) };
}

function addToCart(skuId, meters = 1) {
  const p = getSku(skuId);
  if (!p) return;
  const existing = cart.find(c => c.id === skuId);
  if (existing) existing.qty += meters;
  else cart.push({ ...p, qty: meters });
  renderCart();
  toast(`Added ${p.path}`);
}

function renderCart() {
  const empty = $('cart-empty');
  const list = $('cart-list');
  const t = cartTotals();
  if ($('cart-count')) $('cart-count').textContent = cart.length;
  if ($('held-count')) $('held-count').textContent = held.length;

  if (!list) return;
  if (!cart.length) {
    if (empty) empty.style.display = '';
    list.innerHTML = '';
    updateSummary();
    return;
  }
  if (empty) empty.style.display = 'none';

  list.innerHTML = cart.map(item => `
    <div class="cart-item-rich">
      <div class="cart-item-thumb" style="background:${item.color}"></div>
      <div class="cart-item-body">
        <div class="cart-item-head">
          <div class="cart-item-name">${item.mainName} — ${item.colorName}</div>
          <button type="button" class="cart-item-remove" data-remove="${item.id}" aria-label="Remove">×</button>
        </div>
        <div class="cart-item-meta">
          <span class="cart-item-sku">SKU: ${item.sku} · ${item.width}</span>
          <span class="cart-item-unit-price">${fmt(item.price)}/m</span>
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
  `).join('');

  list.querySelectorAll('[data-qty]').forEach(btn => {
    btn.addEventListener('click', () => {
      const item = cart.find(c => c.id === btn.dataset.qty);
      if (!item) return;
      item.qty = Math.max(0.5, item.qty + parseFloat(btn.dataset.d));
      if (item.qty <= 0) cart = cart.filter(c => c.id !== item.id);
      renderCart();
    });
  });
  list.querySelectorAll('[data-remove]').forEach(btn => {
    btn.addEventListener('click', () => {
      cart = cart.filter(c => c.id !== btn.dataset.remove);
      renderCart();
    });
  });
  updateSummary();
}

function updateSummary() {
  const t = cartTotals();
  if ($('sum-sub')) $('sum-sub').textContent = fmt(t.sub);
  if ($('sum-tax')) $('sum-tax').textContent = fmt(t.tax);
  if ($('sum-total')) $('sum-total').textContent = fmt(t.total);
}

function updateSteps() {
  const hasCart = cart.length > 0;
  $('step-search')?.classList.toggle('done', hasCart);
  $('step-search')?.classList.toggle('active', !hasCart);
  $('step-cart')?.classList.toggle('active', hasCart);
  $('step-cart')?.classList.toggle('done', false);
  $('step-pay')?.classList.toggle('active', false);
}

function initCartActions() {
  $('clear-cart')?.addEventListener('click', () => { cart = []; renderCart(); toast('Cart cleared'); });
  $('hold-order')?.addEventListener('click', () => {
    if (!cart.length) { toast('Cart is empty'); return; }
    held.push([...cart]);
    cart = [];
    renderCart();
    toast(`Order held (${held.length} total)`);
  });
  $('add-discount')?.addEventListener('click', () => toast('Discount (demo)'));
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
let checkoutState = { step: 1, items: [], totals: null, cash: 0, name: '', phone: '', receiptNo: 0 };

function initCheckoutModal() {
  $('checkout-next')?.addEventListener('click', checkoutNext);
  $('checkout-back')?.addEventListener('click', checkoutBack);
  $('checkout-cash')?.addEventListener('input', updateCheckoutChange);
  $('checkout-print')?.addEventListener('click', () => window.print());
  $('checkout-whatsapp')?.addEventListener('click', sendCheckoutWhatsApp);
}

function openCheckout() {
  if (!cart.length) { toast('Add items first'); return; }
  checkoutState = {
    step: 1,
    items: [...cart],
    totals: cartTotals(),
    cash: 0,
    name: '',
    phone: '',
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
    if ($('checkout-name')) $('checkout-name').value = '';
    if ($('checkout-phone')) $('checkout-phone').value = '';
    updateCheckoutChange();
    renderCheckoutStep();
    return;
  }
  if (checkoutState.step === 2) {
    const due = checkoutState.totals.total;
    const got = parseFloat($('checkout-cash')?.value) || 0;
    if (got < due) { toast('Not enough cash'); return; }
    checkoutState.cash = got;
    checkoutState.name = $('checkout-name')?.value.trim() || '';
    checkoutState.phone = $('checkout-phone')?.value.trim() || '';
    checkoutState.step = 3;
    cart = [];
    renderCart();
    renderCheckoutReceipt();
    renderCheckoutStep();
    toast('Payment complete');
    return;
  }
  finishCheckout();
}

function checkoutBack() {
  if (checkoutState.step === 2) {
    checkoutState.step = 1;
    renderCheckoutStep();
  }
}

function finishCheckout() {
  closeModal('checkout-modal');
  checkoutState = { step: 1, items: [], totals: null, cash: 0, name: '', phone: '', receiptNo: 0 };
}

function updateCheckoutChange() {
  const due = checkoutState.totals?.total || cartTotals().total;
  const got = parseFloat($('checkout-cash')?.value) || 0;
  if ($('checkout-change')) $('checkout-change').textContent = fmt(Math.max(0, got - due));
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
        <div class="checkout-preview-item">
          <div class="checkout-preview-thumb" style="background:${i.color}"></div>
          <div class="checkout-preview-info">
            <strong>${i.mainName} — ${i.colorName}</strong>
            <span>${i.sku} · ${fmtM(i.qty)} · ${i.width}</span>
          </div>
          <div class="checkout-preview-amt">${fmt(i.price * i.qty)}</div>
        </div>
      `).join('');
    }
    const totEl = $('checkout-preview-totals');
    if (totEl) {
      totEl.innerHTML = `
        <div class="sum-row"><span>Subtotal</span><span>${fmt(totals.sub)}</span></div>
        <div class="sum-row"><span>Tax (5%)</span><span>${fmt(totals.tax)}</span></div>
        <div class="sum-row sum-total"><span>Total</span><span>${fmt(totals.total)}</span></div>
      `;
    }
  }

  if ($('checkout-receipt-no')) $('checkout-receipt-no').textContent = checkoutState.receiptNo;

  const back = $('checkout-back');
  const cancel = $('checkout-cancel');
  const next = $('checkout-next');
  if (back) back.hidden = step !== 2;
  if (cancel) cancel.hidden = step === 3;
  if (next) {
    next.textContent = step === 1 ? 'Continue to Payment' : step === 2 ? 'Confirm Payment' : 'New Sale';
    next.hidden = false;
  }
}

function renderCheckoutReceipt() {
  const { items, totals, cash, name, phone, receiptNo } = checkoutState;
  const el = $('checkout-receipt');
  if (!el || !totals) return;
  const change = Math.max(0, cash - totals.total);
  const customerLine = name || phone
    ? `<div class="receipt-line"><span>Customer</span><span>${[name, phone].filter(Boolean).join(' · ')}</span></div>`
    : '';
  el.innerHTML = `
    <div class="receipt-head"><h3>Taimoor Lace</h3><p class="muted">Receipt #${receiptNo}</p><p class="muted">${new Date().toLocaleString('en-PK')}</p></div>
    <div class="receipt-divider"></div>
    ${customerLine}
    ${items.map(i => `
      <div class="receipt-line">
        <span>${i.mainName} — ${i.colorName}<br><small>${i.sku} × ${fmtM(i.qty)}</small></span>
        <span>${fmt(i.price * i.qty)}</span>
      </div>
    `).join('')}
    <div class="receipt-divider"></div>
    <div class="receipt-line"><span>Subtotal</span><span>${fmt(totals.sub)}</span></div>
    <div class="receipt-line"><span>Tax (5%)</span><span>${fmt(totals.tax)}</span></div>
    <div class="receipt-line"><strong>Total</strong><strong>${fmt(totals.total)}</strong></div>
    <div class="receipt-line"><span>Cash</span><span>${fmt(cash)}</span></div>
    <div class="receipt-line"><span>Change</span><span>${fmt(change)}</span></div>
    <div class="receipt-divider"></div>
    <p style="text-align:center;margin:0.5rem 0 0;font-size:0.75rem">Thank you for shopping!</p>
  `;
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
    `Receipt #${receiptNo}`,
    new Date().toLocaleString('en-PK'),
    '',
  ];
  if (name) lines.push(`Customer: ${name}`);
  if (phone) lines.push(`Phone: ${phone}`);
  if (name || phone) lines.push('');
  lines.push('*Items*');
  items.forEach(i => {
    lines.push(`• ${i.mainName} — ${i.colorName}`);
    lines.push(`  ${i.sku} × ${fmtM(i.qty)} — ${fmt(i.price * i.qty)}`);
  });
  lines.push('');
  lines.push(`Subtotal: ${fmt(totals.sub)}`);
  lines.push(`Tax (5%): ${fmt(totals.tax)}`);
  lines.push(`*Total: ${fmt(totals.total)}*`);
  lines.push(`Cash: ${fmt(cash)}`);
  lines.push(`Change: ${fmt(change)}`);
  lines.push('');
  lines.push('Thank you for shopping with Taimoor Lace!');
  return lines.join('\n');
}

function sendCheckoutWhatsApp() {
  const phone = checkoutState.phone;
  const text = encodeURIComponent(buildInvoiceText());
  if (!phone) {
    window.open(`https://wa.me/?text=${text}`, '_blank');
    toast('Opening WhatsApp — pick a contact to send');
    return;
  }
  const num = waPhone(phone);
  window.open(`https://wa.me/${num}?text=${text}`, '_blank');
  toast('Invoice opened in WhatsApp');
}

function initFullscreen() {
  const btn = $('fullscreen-btn');
  if (!btn) return;

  const sync = () => {
    const on = !!(document.fullscreenElement || document.webkitFullscreenElement);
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
    return q ? filterSkus(q, cat) : filterByCat(cat);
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
    results = filterSkus(q, 'All');
    hi = 0;
    if (!q.trim()) {
      drop.classList.remove('open');
      drop.innerHTML = '';
      return;
    }
    if (!results.length) {
      drop.innerHTML = `<div class="empty" style="padding:1rem">No match for "${q}"</div>`;
      drop.classList.add('open');
      return;
    }
    drop.innerHTML = results.slice(0, 8).map((p, i) => `
      <button type="button" class="search-hit${i === 0 ? ' on' : ''}" data-sku="${p.id}">
        <div class="sku-thumb" style="background:${p.color}"></div>
        <div class="sku-info">
          <div class="sku-title">${p.path}</div>
          <div class="sku-meta">${p.sku} · ${fmt(p.price)}/m</div>
        </div>
      </button>
    `).join('');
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

  search?.addEventListener('input', () => {
    page = 0;
    renderDrop(search.value);
    renderGrid();
  });

  search?.addEventListener('keydown', e => {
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

  $('search-scan')?.addEventListener('click', () => {
    toast('Scanning barcode…');
    setTimeout(() => {
      const match = allSkus.find(s => s.sku === 'GL-WF-15');
      if (match) addToCart(match.id);
    }, 400);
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
  initFullscreen();
}

/* ── Products page ── */
function initProducts() {
  const tree = $('catalog-tree');
  const chips = $('product-filters');
  if (chips) renderChips(chips, 'filter', 'all');
  if (!tree) return;

  const draw = () => {
    tree.innerHTML = CATALOG.map(main => {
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
  };

  draw();

  if (chips) {
    bindChips(chips, val => {
      document.querySelectorAll('[data-cat]').forEach(el => {
        el.style.display = val === 'all' || el.dataset.cat === val ? '' : 'none';
      });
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
  let main = CATALOG.find(m => m.name.toLowerCase() === wizard.name.toLowerCase() && m.category === wizard.category);
  if (!main) {
    main = { id: `main-${Date.now()}`, name: wizard.name, category: wizard.category, color: '#E2E8F0', variations: [] };
    CATALOG.push(main);
  }
  let v = main.variations.find(x => x.label.toLowerCase() === wizard.color.toLowerCase());
  if (!v) {
    v = { id: `var-${Date.now()}`, label: wizard.color, color: '#E2E8F0', items: [] };
    main.variations.push(v);
  }
  v.items.push({
    id: `sku-${Date.now()}`,
    sku: wizard.sku,
    width: wizard.width,
    pattern: wizard.pattern || 'NEW',
    price: parseFloat(wizard.price) || 0,
    stock: parseFloat(wizard.stock) || 0,
  });
  rebuildSkus();
  initProducts();
  closeModal('wizard-modal');
  toast('Product saved');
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
document.addEventListener('DOMContentLoaded', () => {
  initShell();
  initModals();
  initLogin();
  initPOS();
  initProducts();
  initWizard();
  initCartActions();
});

window.toast = toast;
