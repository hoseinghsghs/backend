<?php

use App\Http\Controllers\StorefrontPaymentController;
use App\Livewire\Admin\Auth\Login;
use App\Livewire\Admin\Catalog\Attributes as AdminAttributes;
use App\Livewire\Admin\Catalog\Taxonomy as AdminTaxonomy;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Inventory\Index as InventoryIndex;
use App\Livewire\Admin\Orders\Index as OrdersIndex;
use App\Livewire\Admin\Orders\Show as OrderShow;
use App\Livewire\Admin\Returns\Index as ReturnsIndex;
use App\Livewire\Admin\Returns\Show as ReturnShow;
use App\Livewire\Admin\Products\Form as ProductForm;
use App\Livewire\Admin\Products\Index as ProductsIndex;
use App\Livewire\Storefront\Account\Addresses;
use App\Livewire\Storefront\Account\CreateReturn;
use App\Livewire\Storefront\Account\OrderDetails;
use App\Livewire\Storefront\Account\Orders;
use App\Livewire\Storefront\Account\Returns;
use App\Livewire\Storefront\Auth\CustomerLogin;
use App\Livewire\Storefront\Cart\Index as CartIndex;
use App\Livewire\Storefront\Checkout;
use App\Livewire\Storefront\CheckoutComplete;
use App\Livewire\Storefront\Home;
use App\Livewire\Storefront\Products\Index as StoreProductsIndex;
use App\Livewire\Storefront\Products\Show as StoreProductShow;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('store.home');
Route::get('/products', StoreProductsIndex::class)->name('store.products');
Route::get('/products/{slug}', StoreProductShow::class)->name('store.product.show');
Route::get('/cart', CartIndex::class)->name('store.cart');
Route::get('/login', CustomerLogin::class)->name('login');

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('store.home');
})->middleware('auth')->name('store.logout');

Route::middleware('auth')->group(function () {
    Route::get('/checkout', Checkout::class)->name('store.checkout');
    Route::get('/checkout/complete/{order}', CheckoutComplete::class)->name('store.checkout.complete');
    Route::post('/orders/{order}/pay', [StorefrontPaymentController::class, 'start'])->name('store.payment.start');

    Route::get('/account/orders', Orders::class)->name('store.account.orders');
    Route::get('/account/addresses', Addresses::class)->name('store.account.addresses');
    Route::get('/account/orders/{order}', OrderDetails::class)->name('store.account.orders.show');
    Route::get('/account/orders/{order}/return', CreateReturn::class)->name('store.account.returns.create');
    Route::get('/account/returns', Returns::class)->name('store.account.returns');
});

Route::get('/admin/login', Login::class)->name('admin.login');
Route::middleware('admin')->group(function () {
    Route::post('/admin/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('admin.login');
    })->name('admin.logout');
    Route::get('/admin', Dashboard::class)->name('admin.dashboard');
    Route::get('/admin/products', ProductsIndex::class)->name('admin.products.index');
    Route::get('/admin/catalog/taxonomy', AdminTaxonomy::class)->name('admin.taxonomy.index');
    Route::get('/admin/catalog/attributes', AdminAttributes::class)->name('admin.attributes.index');
    Route::get('/admin/products/create', ProductForm::class)->name('admin.products.create');
    Route::get('/admin/products/{product}/edit', ProductForm::class)->name('admin.products.edit');
    Route::get('/admin/inventory', InventoryIndex::class)->name('admin.inventory.index');
    Route::get('/admin/orders', OrdersIndex::class)->name('admin.orders.index');
    Route::get('/admin/orders/{order}', OrderShow::class)->name('admin.orders.show');
    Route::get('/admin/returns', ReturnsIndex::class)->name('admin.returns.index');
    Route::get('/admin/returns/{returnId}', ReturnShow::class)->name('admin.returns.show');
});
