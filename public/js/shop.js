(() => {
  const searchToggle = document.getElementById('store-search-toggle');
  const searchBar = document.getElementById('store-search-bar');
  const searchInput = document.getElementById('store-search-input');
  const grid = document.getElementById('store-product-grid');
  const viewBtns = document.querySelectorAll('.store-view-toggle button');

  searchToggle?.addEventListener('click', () => {
    searchBar?.classList.toggle('is-open');
    if (searchBar?.classList.contains('is-open')) {
      searchInput?.focus();
    }
  });

  viewBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      viewBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const view = btn.dataset.view || 'grid';
      grid?.classList.toggle('is-list', view === 'list');
    });
  });

  document.querySelectorAll('.store-wishlist').forEach(btn => {
    btn.addEventListener('click', () => {
      btn.classList.toggle('active');
    });
  });
})();
