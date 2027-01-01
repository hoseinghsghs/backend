<?php

use App\Livewire\Admin\Auth\Login;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Inventory\Index as InventoryIndex;
use App\Livewire\Admin\Orders\Index as OrdersIndex;
use App\Livewire\Admin\Orders\Show as OrderShow;
use App\Livewire\Admin\Returns\Index as ReturnsIndex;
use App\Livewire\Admin\Returns\Show as ReturnShow;
use App\Livewire\Admin\Products\Form as ProductForm;
use App\Livewire\Admin\Products\Index as ProductsIndex;
use App\Livewire\Storefront\Cart\Index as CartIndex;
use App\Livewire\Storefront\Home;
use App\Livewire\Storefront\Products\Index as StoreProductsIndex;
use App\Livewire\Storefront\Products\Show as StoreProductShow;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('store.home');
Route::get('/products', StoreProductsIndex::class)->name('store.products');
Route::get('/products/{slug}', StoreProductShow::class)->name('store.product.show');
Route::get('/cart', CartIndex::class)->name('store.cart');

Route::get('/admin/login', Login::class)->name('admin.login');
Route::middleware('admin')->group(function () {
    Route::get('/admin', Dashboard::class)->name('admin.dashboard');
    Route::get('/admin/products', ProductsIndex::class)->name('admin.products.index');
    Route::get('/admin/products/create', ProductForm::class)->name('admin.products.create');
    Route::get('/admin/products/{product}/edit', ProductForm::class)->name('admin.products.edit');
    Route::get('/admin/inventory', InventoryIndex::class)->name('admin.inventory.index');
    Route::get('/admin/orders', OrdersIndex::class)->name('admin.orders.index');
    Route::get('/admin/orders/{order}', OrderShow::class)->name('admin.orders.show');
    Route::get('/admin/returns', ReturnsIndex::class)->name('admin.returns.index');
    Route::get('/admin/returns/{returnId}', ReturnShow::class)->name('admin.returns.show');
});
