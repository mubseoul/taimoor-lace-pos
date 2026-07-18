<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SyncController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ShopController::class, 'index'])->name('shop');
Route::get('/product/{product}/{variation}', [ShopController::class, 'show'])->name('shop.product');
Route::redirect('/shop', '/');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('pos.auth')->group(function () {
    Route::get('/dashboard', [PageController::class, 'dashboard'])->name('dashboard');
    Route::get('/pos', [PageController::class, 'pos'])->name('pos');
    Route::get('/products', [PageController::class, 'products'])->name('products');
    Route::get('/customers', [PageController::class, 'customers'])->name('customers');
    Route::get('/sales', [PageController::class, 'sales'])->name('sales');
    Route::get('/inventory', [PageController::class, 'inventory'])->name('inventory');
    Route::get('/reports', [PageController::class, 'reports'])->name('reports');
    Route::get('/settings', [PageController::class, 'settings'])->name('settings');

    Route::get('/api/sync/bootstrap', [SyncController::class, 'bootstrap'])->name('sync.bootstrap');
    Route::post('/api/sync/push', [SyncController::class, 'push'])->name('sync.push');

    Route::get('/api/customers', [CustomerController::class, 'index'])->name('api.customers.index');
    Route::post('/api/customers', [CustomerController::class, 'store'])->name('api.customers.store');
    Route::post('/api/catalog/products', [CatalogController::class, 'store'])->name('api.catalog.store');
    Route::patch('/api/inventory/skus/{code}', [InventoryController::class, 'adjust'])->name('api.inventory.adjust');
    Route::get('/api/settings', [SettingsController::class, 'show'])->name('api.settings.show');
    Route::put('/api/settings', [SettingsController::class, 'update'])->name('api.settings.update');
    Route::get('/api/sales/{sale}', [SaleController::class, 'show'])->name('api.sales.show');
    Route::post('/api/sales/{sale}/refund', [SaleController::class, 'refund'])->name('api.sales.refund');
});
