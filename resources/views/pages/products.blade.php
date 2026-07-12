@extends('layouts.app')

@section('title', 'Products')

@section('content')
<div class="page-head">
  <h1>Product Catalog</h1>
  <button type="button" class="btn btn-blue" data-wizard>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Add Product
  </button>
</div>
<p class="muted" style="margin:-1rem 0 1.25rem">3 levels: Main product → Color → SKU (width). Sold by the meter.</p>
<div class="chips" id="product-filters"></div>
<div id="catalog-tree"></div>
<div class="list-pagination catalog-pagination" id="catalog-pagination" hidden></div>
@endsection

@push('modals')
<div class="modal-bg" id="wizard-modal" aria-hidden="true">
  <div class="modal wide" role="dialog">
    <div class="modal-head">
      <div><h2>Add Product</h2><p class="muted" id="wizard-sub" style="margin:0.25rem 0 0;font-size:0.875rem">Step 1: Category</p></div>
      <button class="btn btn-ghost" data-close="wizard-modal">×</button>
    </div>
    <div class="wizard-bar" id="wizard-bar"></div>
    <div class="modal-body" id="wizard-body"></div>
    <div class="modal-foot" style="justify-content:space-between">
      <button type="button" class="btn btn-outline" id="wizard-back">← Back</button>
      <button type="button" class="btn btn-blue" id="wizard-next">Next →</button>
    </div>
  </div>
</div>
@endpush
