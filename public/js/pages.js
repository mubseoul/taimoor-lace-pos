/* Page-specific handlers */

const Pages = (() => {
  function initCustomers() {
    $('open-add-customer')?.addEventListener('click', () => openModal('customer-page-modal'));
    $('page-customer-save')?.addEventListener('click', async () => {
      const name = $('page-customer-name')?.value.trim();
      const phone = $('page-customer-phone')?.value.trim() || '';
      if (!name) { toast('Enter customer name', 'error'); return; }
      try {
        await TaimoorApi.post(window.TAIMOOR_API.customersStore, { name, phone });
        closeModal('customer-page-modal');
        toast('Customer saved');
        location.reload();
      } catch (err) {
        toast(err.message, 'error');
      }
    });
  }

  let adjustCode = null;

  function initInventory() {
    document.querySelectorAll('.adjust-stock-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        adjustCode = btn.dataset.code;
        if ($('adjust-sku-label')) $('adjust-sku-label').textContent = adjustCode;
        if ($('adjust-stock')) $('adjust-stock').value = btn.dataset.stock;
        openModal('adjust-modal');
      });
    });

    $('adjust-save')?.addEventListener('click', async () => {
      if (!adjustCode) return;
      const stock = parseFloat($('adjust-stock')?.value);
      if (Number.isNaN(stock) || stock < 0) { toast('Enter valid stock', 'error'); return; }
      try {
        const url = `${window.TAIMOOR_API.inventoryAdjust}/${encodeURIComponent(adjustCode)}`;
        await TaimoorApi.patch(url, { stock });
        closeModal('adjust-modal');
        toast('Stock updated');
        location.reload();
      } catch (err) {
        toast(err.message, 'error');
      }
    });
  }

  function setSettingsStatus(id, message, type = '') {
    const el = $(id);
    if (!el) return;
    el.textContent = message;
    el.className = `settings-status${type ? ` settings-status-${type}` : ''}`;
  }

  async function saveSettings(button, payload, statusId, successMessage) {
    if (!button) return;
    const original = button.textContent;
    button.disabled = true;
    setSettingsStatus(statusId, 'Saving…');
    try {
      const data = await TaimoorApi.put(window.TAIMOOR_API.settingsUpdate, payload);
      window.TAIMOOR_SETTINGS = data;
      setSettingsStatus(statusId, successMessage, 'ok');
      button.textContent = 'Saved';
      setTimeout(() => {
        button.textContent = original;
        button.disabled = false;
      }, 1200);
    } catch (err) {
      setSettingsStatus(statusId, err.message || 'Could not save settings', 'error');
      button.textContent = original;
      button.disabled = false;
    }
  }

  function initSettings() {
    $('save-shop-info')?.addEventListener('click', () => {
      saveSettings($('save-shop-info'), {
        shop_name: $('set-shop-name')?.value.trim(),
        address: $('set-address')?.value.trim(),
        phone: $('set-phone')?.value.trim(),
      }, 'settings-shop-status', 'Shop info saved');
    });

    $('save-pos-options')?.addEventListener('click', () => {
      saveSettings($('save-pos-options'), {
        tax_rate: parseFloat($('set-tax')?.value) || 0,
        low_stock_threshold: parseFloat($('set-low-stock')?.value) || 0,
      }, 'settings-pos-status', 'POS options saved');
    });
  }

  function formatRs(amount) {
    return `Rs ${Number(amount || 0).toLocaleString()}`;
  }

  function formatSaleDate(iso) {
    if (!iso) return '—';
    const d = new Date(iso);
    const today = new Date();
    const sameDay = d.toDateString() === today.toDateString();
    const datePart = sameDay ? 'Today' : d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
    const timePart = d.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
    return `${datePart} · ${timePart}`;
  }

  function renderSaleDetail(sale) {
    const body = $('sale-detail-body');
    const title = $('sale-detail-title');
    const subtitle = $('sale-detail-subtitle');
    if (!body || !title) return;

    title.textContent = sale.receipt_no;
    if (subtitle) subtitle.textContent = formatSaleDate(sale.created_at);

    const customer = sale.customer_name || 'Walk-in';
    const phoneBlock = sale.customer_phone
      ? `<div><dt>Phone</dt><dd>${sale.customer_phone}</dd></div>`
      : '';
    const cashier = sale.cashier_name || '—';
    const discount = sale.discount_amount > 0
      ? `<div class="sale-detail-totals-row"><span>Discount</span><span>− ${formatRs(sale.discount_amount)}</span></div>`
      : '';

    const items = (sale.items || []).map(item => `
      <tr>
        <td>${item.name}</td>
        <td class="muted">${item.sku_code}</td>
        <td>${Number(item.qty).toFixed(1)}</td>
        <td>${formatRs(item.unit_price)}</td>
        <td><strong>${formatRs(item.line_total)}</strong></td>
      </tr>
    `).join('');

    body.innerHTML = `
      <dl class="sale-detail-meta">
        <div><dt>Customer</dt><dd>${customer}</dd></div>
        ${phoneBlock}
        <div><dt>Cashier</dt><dd>${cashier}</dd></div>
        <div><dt>Payment</dt><dd>${sale.payment_method}</dd></div>
        <div><dt>Items</dt><dd>${sale.items_count}</dd></div>
        <div><dt>Meters</dt><dd>${Number(sale.meters).toFixed(1)} m</dd></div>
        <div><dt>Cash received</dt><dd>${formatRs(sale.cash_received ?? sale.total)}</dd></div>
      </dl>
      <div class="table-wrap"><table>
        <thead><tr><th>Item</th><th>SKU</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
        <tbody>${items || '<tr><td colspan="5" class="muted">No line items</td></tr>'}</tbody>
      </table></div>
      <div class="sale-detail-totals">
        <div class="sale-detail-totals-row"><span>Subtotal</span><span>${formatRs(sale.subtotal)}</span></div>
        ${discount}
        <div class="sale-detail-totals-row"><span>Tax</span><span>${formatRs(sale.tax)}</span></div>
        <div class="sale-detail-totals-row total"><span>Total</span><span>${formatRs(sale.total)}</span></div>
      </div>
    `;
  }

  async function openSaleDetail(saleId) {
    if (!saleId) return;
    openModal('sale-detail-modal');
    const body = $('sale-detail-body');
    if (body) body.innerHTML = '<p class="muted">Loading…</p>';

    try {
      const url = `${window.TAIMOOR_API.salesShow}/${saleId}`;
      const sale = await TaimoorApi.get(url);
      renderSaleDetail(sale);
    } catch (err) {
      if (body) body.innerHTML = `<p class="muted">${err.message || 'Could not load sale'}</p>`;
    }
  }

  function initSales() {
    $('open-sales-filters')?.addEventListener('click', () => openModal('sales-filters-modal'));

    document.querySelectorAll('.sales-period-chips .chip[type="submit"]').forEach(btn => {
      btn.addEventListener('click', () => {
        const from = $('filter-date-from');
        const to = $('filter-date-to');
        if (from) from.value = '';
        if (to) to.value = '';
      });
    });

    $('toggle-custom-dates')?.addEventListener('click', () => {
      const panel = $('sales-custom-dates');
      panel?.classList.toggle('is-open');
      if (panel?.classList.contains('is-open')) {
        $('filter-date-from')?.focus();
      }
    });

    document.querySelectorAll('.view-sale-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        openSaleDetail(btn.dataset.saleId);
      });
    });

    document.querySelectorAll('.sales-row').forEach(row => {
      row.addEventListener('click', () => openSaleDetail(row.dataset.saleId));
    });
  }

  function initReports() {
    const rangeBtn = $('reports-range-btn');
    const rangePop = $('reports-range-pop');
    const exportBtn = $('reports-export-btn');

    rangeBtn?.addEventListener('click', (e) => {
      e.stopPropagation();
      if (!rangePop) return;
      rangePop.hidden = !rangePop.hidden;
    });

    document.addEventListener('click', (e) => {
      if (!rangePop || rangePop.hidden) return;
      if (rangePop.contains(e.target) || rangeBtn?.contains(e.target)) return;
      rangePop.hidden = true;
    });

    exportBtn?.addEventListener('click', () => {
      const report = window.TAIMOOR_REPORT;
      if (!report) return;

      const rows = [
        ['Report', report.rangeLabel],
        [],
        ['Summary'],
        ['Total Revenue', report.summary.revenue.value],
        ['Total Sales', report.summary.orders.value],
        ['Avg Order Value', report.summary.avg_order.value],
        ['Total Profit', report.summary.profit.value],
        [],
        ['Category', 'Revenue', 'Share %'],
        ...report.categories.map(c => [c.name, c.revenue, c.share_percent]),
        [],
        ['SKU', 'Meters', 'Revenue', 'Share %'],
        ...report.topSkus.map(s => [s.code, s.meters, s.revenue, s.share_percent]),
        [],
        ['Channel', 'Revenue', 'Share %'],
        ...report.channels.map(c => [c.name, c.revenue, c.percent]),
      ];

      const csv = rows.map(row => row.map(cell => {
        const val = cell ?? '';
        const str = String(val);
        return /[",\n]/.test(str) ? `"${str.replace(/"/g, '""')}"` : str;
      }).join(',')).join('\n');

      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = `taimoor-report-${report.from}-to-${report.to}.csv`;
      link.click();
      URL.revokeObjectURL(url);
    });
  }

  function init(page) {
    if (page === 'customers') initCustomers();
    if (page === 'inventory') initInventory();
    if (page === 'settings') initSettings();
    if (page === 'sales') initSales();
    if (page === 'reports') initReports();
  }

  return { init };
})();

window.Pages = Pages;
