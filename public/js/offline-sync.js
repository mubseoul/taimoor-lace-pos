/* Taimoor Lace POS — Offline sync (IndexedDB + queue) */

const PosOffline = (() => {
  const DB_NAME = 'taimoor-pos';
  const DB_VERSION = 1;
  let db = null;
  const listeners = new Set();

  function cfg() {
    return window.TAIMOOR_SYNC || {};
  }

  function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
  }

  function emit(status) {
    listeners.forEach(fn => fn(status));
  }

  function isOnline() {
    return navigator.onLine;
  }

  function openDb() {
    if (db) return Promise.resolve(db);
    return new Promise((resolve, reject) => {
      const req = indexedDB.open(DB_NAME, DB_VERSION);
      req.onupgradeneeded = () => {
        const database = req.result;
        if (!database.objectStoreNames.contains('meta')) database.createObjectStore('meta');
        if (!database.objectStoreNames.contains('pending_sales')) {
          database.createObjectStore('pending_sales', { keyPath: 'client_ref' });
        }
      };
      req.onsuccess = () => { db = req.result; resolve(db); };
      req.onerror = () => reject(req.error);
    });
  }

  function txStore(store, mode = 'readonly') {
    return db.transaction(store, mode).objectStore(store);
  }

  async function getMeta(key) {
    await openDb();
    return new Promise((resolve, reject) => {
      const req = txStore('meta').get(key);
      req.onsuccess = () => resolve(req.result ?? null);
      req.onerror = () => reject(req.error);
    });
  }

  async function setMeta(key, value) {
    await openDb();
    return new Promise((resolve, reject) => {
      const req = txStore('meta', 'readwrite').put(value, key);
      req.onsuccess = () => resolve();
      req.onerror = () => reject(req.error);
    });
  }

  async function registerServiceWorker() {
    if (!('serviceWorker' in navigator)) return;
    try {
      await navigator.serviceWorker.register('/sw.js', { scope: '/' });
    } catch (_) { /* optional */ }
  }

  async function saveCatalog(categories, catalog) {
    await setMeta('catalog', {
      categories,
      catalog,
      saved_at: new Date().toISOString(),
    });
  }

  async function getCatalog() {
    return getMeta('catalog');
  }

  async function savePosState(state) {
    await setMeta('pos_state', { ...state, saved_at: new Date().toISOString() });
  }

  async function loadPosState() {
    return getMeta('pos_state');
  }

  async function queueSale(sale) {
    await openDb();
    return new Promise((resolve, reject) => {
      const req = txStore('pending_sales', 'readwrite').put(sale);
      req.onsuccess = () => resolve();
      req.onerror = () => reject(req.error);
    });
  }

  async function getPendingSales() {
    await openDb();
    return new Promise((resolve, reject) => {
      const req = txStore('pending_sales').getAll();
      req.onsuccess = () => resolve(req.result || []);
      req.onerror = () => reject(req.error);
    });
  }

  async function removePendingSales(clientRefs) {
    await openDb();
    const store = txStore('pending_sales', 'readwrite');
    await Promise.all(clientRefs.map(ref => new Promise((resolve, reject) => {
      const req = store.delete(ref);
      req.onsuccess = () => resolve();
      req.onerror = () => reject(req.error);
    })));
  }

  async function fetchBootstrap() {
    const url = cfg().bootstrapUrl;
    if (!url || !isOnline()) return null;
    const res = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (!res.ok) throw new Error('Bootstrap failed');
    return res.json();
  }

  async function getStatus() {
    const pending = await getPendingSales();
    return {
      online: isOnline(),
      pending: pending.length,
      mode: !isOnline() ? 'offline' : pending.length ? 'pending' : 'online',
    };
  }

  async function refreshStatus(syncing = false) {
    const pending = (await getPendingSales()).length;
    const status = {
      online: isOnline(),
      pending,
      syncing,
      mode: syncing ? 'syncing' : !isOnline() ? 'offline' : pending ? 'pending' : 'online',
    };
    emit(status);
    return status;
  }

  async function sync() {
    if (!isOnline()) {
      return refreshStatus(false);
    }

    await refreshStatus(true);

    try {
      const bootstrap = await fetchBootstrap();
      if (bootstrap?.catalog) {
        await saveCatalog(bootstrap.categories, bootstrap.catalog);
        window.TAIMOOR_CATEGORIES = bootstrap.categories;
        window.TAIMOOR_CATALOG = bootstrap.catalog;
        if (bootstrap.settings) window.TAIMOOR_SETTINGS = bootstrap.settings;
        if (typeof rebuildSkus === 'function') rebuildSkus();
        if (typeof window.onCatalogSynced === 'function') window.onCatalogSynced();
      }
    } catch (_) { /* keep cached catalog */ }

    const pending = await getPendingSales();
    if (!pending.length) {
      return refreshStatus(false);
    }

    const url = cfg().pushUrl;
    if (!url) return refreshStatus(false);

    try {
      const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf(),
        },
        body: JSON.stringify({ sales: pending }),
      });

      if (!res.ok) throw new Error('Push failed');

      const data = await res.json();
      const syncedRefs = (data.results || []).map(r => r.client_ref);
      if (syncedRefs.length) await removePendingSales(syncedRefs);
    } catch (err) {
      emit({ online: isOnline(), pending: (await getPendingSales()).length, syncing: false, mode: 'pending', error: err.message });
      return refreshStatus(false);
    }

    return refreshStatus(false);
  }

  async function init() {
    await openDb();
    await registerServiceWorker();
    window.addEventListener('online', () => sync());
    await refreshStatus(false);
    return sync();
  }

  function onStatusChange(fn) {
    listeners.add(fn);
    return () => listeners.delete(fn);
  }

  function buildSaleFromCheckout(state) {
    const items = state.items || [];
    const totals = state.totals || {};
    return {
      client_ref: crypto.randomUUID(),
      receipt_no: `#${state.receiptNo}`,
      items_count: items.length,
      meters: items.reduce((s, i) => s + i.qty, 0),
      subtotal: Math.round(totals.sub || 0),
      discount_amount: Math.round(totals.discount || 0),
      tax: Math.round(totals.tax || 0),
      total: Math.round(totals.total || 0),
      cash_received: Math.round(state.cash || 0),
      payment_method: 'Cash',
      customer_id: state.customerId || null,
      customer_name: state.name || null,
      customer_phone: state.phone || null,
      sold_at: new Date().toISOString(),
      items: items.map(i => ({
        sku_code: i.isCustom ? 'CUSTOM' : i.sku,
        name: i.isCustom ? i.mainName : `${i.mainName} — ${i.colorName}`,
        qty: i.qty,
        unit_price: i.price,
        line_total: Math.round(i.price * i.qty),
      })),
    };
  }

  return {
    init,
    sync,
    saveCatalog,
    getCatalog,
    savePosState,
    loadPosState,
    queueSale,
    getPendingSales,
    buildSaleFromCheckout,
    onStatusChange,
    isOnline,
    getStatus,
  };
})();

window.PosOffline = PosOffline;
