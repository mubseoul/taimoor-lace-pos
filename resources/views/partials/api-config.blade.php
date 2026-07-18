<script>
  window.TAIMOOR_API = {
    customers: @json(route('api.customers.index')),
    customersStore: @json(route('api.customers.store')),
    catalogStore: @json(route('api.catalog.store')),
    settings: @json(route('api.settings.show')),
    settingsUpdate: @json(route('api.settings.update')),
    inventoryAdjust: @json(url('/api/inventory/skus')),
    salesShow: @json(url('/api/sales')),
    salesRefund: @json(url('/api/sales')),
  };
  window.TAIMOOR_SETTINGS = @json($shopSettings ?? null);
</script>
