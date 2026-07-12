/* Taimoor Lace — API helper */

const TaimoorApi = (() => {
  function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
  }

  async function request(url, options = {}) {
    const res = await fetch(url, {
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf(),
        ...(options.headers || {}),
      },
      ...options,
    });

    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
      throw new Error(firstError || data.message || 'Request failed');
    }
    return data;
  }

  function applyCatalog(data) {
    if (!data?.catalog) return;
    window.TAIMOOR_CATEGORIES = data.categories;
    window.TAIMOOR_CATALOG = data.catalog;
    if (typeof rebuildSkus === 'function') rebuildSkus();
    if (typeof window.onCatalogSynced === 'function') window.onCatalogSynced();
  }

  return {
    get: url => request(url),
    post: (url, body) => request(url, { method: 'POST', body: JSON.stringify(body) }),
    put: (url, body) => request(url, { method: 'PUT', body: JSON.stringify(body) }),
    patch: (url, body) => request(url, { method: 'PATCH', body: JSON.stringify(body) }),
    applyCatalog,
  };
})();

window.TaimoorApi = TaimoorApi;
