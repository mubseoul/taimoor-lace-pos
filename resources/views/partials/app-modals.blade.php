<!-- Shared modals -->
<div class="modal-bg" id="customer-modal" aria-hidden="true">
  <div class="modal" role="dialog">
    <div class="modal-head">
      <div><h2>Select Customer</h2><p class="muted">Optional — for this sale</p></div>
      <button type="button" class="btn btn-ghost" data-close="customer-modal">×</button>
    </div>
    <div class="modal-body">
      <div class="field">
        <label for="customer-search">Search</label>
        <input type="search" id="customer-search" placeholder="Name or phone…" autocomplete="off">
      </div>
      <div class="customer-pick-list" id="customer-pick-list"></div>
      <div class="field-row mt-2">
        <div class="field"><label for="new-customer-name">New customer</label><input type="text" id="new-customer-name" placeholder="Name"></div>
        <div class="field"><label for="new-customer-phone">Phone</label><input type="tel" id="new-customer-phone" placeholder="03XX…"></div>
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-outline" id="customer-walkin">Walk-in</button>
      <button type="button" class="btn btn-blue" id="customer-save-new">Add & Select</button>
    </div>
  </div>
</div>

<div class="modal-bg" id="calculator-modal" aria-hidden="true">
  <div class="modal calc-modal" role="dialog" aria-labelledby="calc-title">
    <div class="modal-head">
      <div><h2 id="calc-title">Calculator</h2><p class="muted">Quick totals for cash &amp; meters</p></div>
      <button type="button" class="btn btn-ghost" data-close="calculator-modal">×</button>
    </div>
    <div class="modal-body calc-body">
      <div class="calc-display-wrap">
        <div class="calc-display" id="calc-display" aria-live="polite">0</div>
      </div>
      <div class="calc-keys" id="calc-keys">
        <button type="button" class="calc-key calc-fn" data-calc="C">C</button>
        <button type="button" class="calc-key calc-fn" data-calc="back">⌫</button>
        <button type="button" class="calc-key calc-op" data-calc="/">÷</button>
        <button type="button" class="calc-key calc-op" data-calc="*">×</button>
        <button type="button" class="calc-key" data-calc="7">7</button>
        <button type="button" class="calc-key" data-calc="8">8</button>
        <button type="button" class="calc-key" data-calc="9">9</button>
        <button type="button" class="calc-key calc-op" data-calc="-">−</button>
        <button type="button" class="calc-key" data-calc="4">4</button>
        <button type="button" class="calc-key" data-calc="5">5</button>
        <button type="button" class="calc-key" data-calc="6">6</button>
        <button type="button" class="calc-key calc-op" data-calc="+">+</button>
        <button type="button" class="calc-key" data-calc="1">1</button>
        <button type="button" class="calc-key" data-calc="2">2</button>
        <button type="button" class="calc-key" data-calc="3">3</button>
        <button type="button" class="calc-key calc-eq" data-calc="=">=</button>
        <button type="button" class="calc-key calc-zero" data-calc="0">0</button>
        <button type="button" class="calc-key" data-calc=".">.</button>
      </div>
    </div>
  </div>
</div>

<div class="modal-bg" id="custom-item-modal" aria-hidden="true">
  <div class="modal" role="dialog">
    <div class="modal-head">
      <div><h2>Custom Item</h2><p class="muted">Add a one-off charge or service</p></div>
      <button type="button" class="btn btn-ghost" data-close="custom-item-modal">×</button>
    </div>
    <div class="modal-body">
      <div class="field">
        <label for="custom-item-name">Description</label>
        <input type="text" id="custom-item-name" placeholder="Or pick a quick name below" autocomplete="off">
      </div>
      <div class="custom-item-suggestions">
        <span class="custom-item-suggestions-label">Quick pick</span>
        <div class="custom-item-suggestion-chips" id="custom-item-suggestions"></div>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="custom-item-price">Price (Rs)</label>
          <input type="number" id="custom-item-price" min="1" step="1" placeholder="0">
        </div>
        <div class="field">
          <label for="custom-item-qty">Quantity (m)</label>
          <input type="number" id="custom-item-qty" min="0.5" step="0.5" value="1">
        </div>
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-blue" id="custom-item-add">Add to cart</button>
    </div>
  </div>
</div>

<div class="modal-bg" id="held-sales-modal" aria-hidden="true">
  <div class="modal" role="dialog">
    <div class="modal-head">
      <div><h2>Held Sales</h2><p class="muted">Choose a sale to load into the cart</p></div>
      <button type="button" class="btn btn-ghost" data-close="held-sales-modal">×</button>
    </div>
    <div class="modal-body">
      <div class="held-pick-list" id="held-pick-list"></div>
    </div>
  </div>
</div>

<div class="modal-bg" id="discount-modal" aria-hidden="true">
  <div class="modal" role="dialog">
    <div class="modal-head">
      <div><h2>Apply Discount</h2></div>
      <button type="button" class="btn btn-ghost" data-close="discount-modal">×</button>
    </div>
    <div class="modal-body">
      <div class="field">
        <label for="discount-type">Type</label>
        <select id="discount-type">
          <option value="fixed">Fixed amount (Rs)</option>
          <option value="percent">Percentage (%)</option>
        </select>
      </div>
      <div class="field">
        <label for="discount-value">Value</label>
        <input type="number" id="discount-value" min="0" step="1" placeholder="0">
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-outline" id="discount-clear">Remove</button>
      <button type="button" class="btn btn-blue" id="discount-apply">Apply</button>
    </div>
  </div>
</div>

<div class="modal-bg" id="scan-modal" aria-hidden="true">
  <div class="modal" role="dialog">
    <div class="modal-head">
      <div><h2>Scan / Enter Barcode</h2><p class="muted">Type SKU or scan with a barcode scanner</p></div>
      <button type="button" class="btn btn-ghost" data-close="scan-modal">×</button>
    </div>
    <div class="modal-body">
      <div class="field">
        <label for="scan-input">SKU / Barcode</label>
        <input type="text" id="scan-input" placeholder="e.g. GL-WF-15" autocomplete="off">
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-blue" id="scan-submit">Add to cart</button>
    </div>
  </div>
</div>

<div class="modal-bg" id="adjust-modal" aria-hidden="true">
  <div class="modal" role="dialog">
    <div class="modal-head">
      <div><h2>Adjust Stock</h2><p class="muted" id="adjust-sku-label">SKU</p></div>
      <button type="button" class="btn btn-ghost" data-close="adjust-modal">×</button>
    </div>
    <div class="modal-body">
      <div class="field">
        <label for="adjust-stock">On hand (meters)</label>
        <input type="number" id="adjust-stock" min="0" step="0.1">
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-blue" id="adjust-save">Save</button>
    </div>
  </div>
</div>

<div class="modal-bg" id="customer-page-modal" aria-hidden="true">
  <div class="modal" role="dialog">
    <div class="modal-head">
      <div><h2>Add Customer</h2></div>
      <button type="button" class="btn btn-ghost" data-close="customer-page-modal">×</button>
    </div>
    <div class="modal-body">
      <div class="field"><label for="page-customer-name">Name</label><input type="text" id="page-customer-name"></div>
      <div class="field"><label for="page-customer-phone">Phone</label><input type="tel" id="page-customer-phone"></div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn btn-blue" id="page-customer-save">Save Customer</button>
    </div>
  </div>
</div>
