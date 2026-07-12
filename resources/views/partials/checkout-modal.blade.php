<!-- Checkout flow: Preview → Payment → Complete -->
<div class="modal-bg" id="checkout-modal" aria-hidden="true">
  <div class="modal wide checkout-modal" role="dialog" aria-labelledby="checkout-title">
    <div class="modal-head">
      <div>
        <h2 id="checkout-title">Order Preview</h2>
        <p class="checkout-sub muted" id="checkout-sub">Review items before payment</p>
      </div>
      <button type="button" class="btn btn-ghost" data-close="checkout-modal" aria-label="Close">×</button>
    </div>

    <div class="checkout-steps" id="checkout-steps">
      <div class="checkout-step on" data-step="1"><span>1</span> Preview</div>
      <div class="checkout-step" data-step="2"><span>2</span> Payment</div>
      <div class="checkout-step" data-step="3"><span>3</span> Complete</div>
    </div>

    <div class="modal-body checkout-body">
      <!-- Step 1: Preview -->
      <div class="checkout-panel" id="checkout-panel-preview">
        <div class="checkout-preview-list" id="checkout-preview-list"></div>
        <div class="checkout-preview-totals" id="checkout-preview-totals"></div>
      </div>

      <!-- Step 2: Payment -->
      <div class="checkout-panel hidden" id="checkout-panel-payment">
        <div class="checkout-pay-due">
          <span>Amount due</span>
          <strong id="checkout-due">Rs 0</strong>
        </div>
        <div class="field-row">
          <div class="field">
            <label for="checkout-name">Customer name <span class="label-opt">(optional)</span></label>
            <input type="text" id="checkout-name" placeholder="e.g. Sara Ahmed" autocomplete="name">
          </div>
          <div class="field">
            <label for="checkout-phone">Phone <span class="label-opt">(optional)</span></label>
            <input type="tel" id="checkout-phone" placeholder="03XX XXXXXXX" autocomplete="tel">
          </div>
        </div>
        <div class="field checkout-cash-field">
          <label for="checkout-cash">Cash received</label>
          <div class="checkout-cash-row">
            <input type="number" id="checkout-cash" min="0" step="1" placeholder="0" inputmode="numeric">
            <button type="button" class="btn btn-outline checkout-exact-btn" id="checkout-exact-cash">Exact amount</button>
          </div>
        </div>
        <div class="checkout-change-box">
          <span>Change due</span>
          <strong id="checkout-change">Rs 0</strong>
        </div>
        <p class="hint checkout-hint">Cash only · name and phone are optional for receipt &amp; WhatsApp</p>
      </div>

      <!-- Step 3: Complete -->
      <div class="checkout-panel hidden" id="checkout-panel-complete">
        <div class="checkout-success">
          <div class="checkout-success-icon">✓</div>
          <h3>Payment received</h3>
          <p class="muted">Receipt #<span id="checkout-receipt-no">1043</span></p>
        </div>
        <div class="receipt receipt-print" id="checkout-receipt"></div>
        <div class="checkout-actions">
          <button type="button" class="btn btn-outline btn-block" id="checkout-print">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Print receipt
          </button>
          <button type="button" class="btn btn-whatsapp btn-block hidden" id="checkout-whatsapp">
            <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            Send invoice on WhatsApp
          </button>
        </div>
      </div>
    </div>

    <div class="modal-foot checkout-foot" id="checkout-foot">
      <button type="button" class="btn btn-outline" id="checkout-back" hidden>← Back</button>
      <button type="button" class="btn btn-outline" data-close="checkout-modal" id="checkout-cancel">Cancel</button>
      <button type="button" class="btn btn-checkout" id="checkout-next">Continue to Payment</button>
    </div>
  </div>
</div>
