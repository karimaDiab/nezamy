<?php

use App\Http\Middleware\ExpireHolds;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SizeSetController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('landing'))->name('home');

// لينك الطلب: مفتوح لأي حد معاه اللينك
Route::get('s/{brand}', [ShopController::class, 'show'])->middleware(ExpireHolds::class)->name('shop.show');
Route::post('s/{brand}', [ShopController::class, 'store'])->middleware(['throttle:8,1', ExpireHolds::class])->name('shop.store');
Route::get('s/{brand}/done/{number}', [ShopController::class, 'done'])->middleware('signed')->whereNumber('number')->name('shop.done');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware(['auth', ExpireHolds::class])->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('orders', OrderController::class)->except('show');
    Route::get('orders/print', [ShippingController::class, 'print'])->name('orders.print');
    Route::patch('orders/{order}/paid', [ShippingController::class, 'paid'])->name('orders.paid');
    Route::resource('suppliers', SupplierController::class);
    Route::post('suppliers/{supplier}/entries', [SupplierController::class, 'entry'])->name('suppliers.entries.store');
    Route::delete('suppliers/{supplier}/entries/{entry}', [SupplierController::class, 'destroyEntry'])->name('suppliers.entries.destroy');
    Route::resource('production', ProductionController::class)->only(['index', 'create', 'store', 'show'])->parameters(['production' => 'production']);
    Route::post('production/{production}/receive', [ProductionController::class, 'receive'])->name('production.receive');
    Route::patch('production/{production}/close', [ProductionController::class, 'close'])->name('production.close');
    Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'destroy']);
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('shipping', [ShippingController::class, 'index'])->name('shipping.index');
    Route::get('shipping/settle/{courier}', [ShippingController::class, 'settleForm'])->name('shipping.settle');
    Route::post('shipping/settlements', [ShippingController::class, 'settle'])->name('shipping.settlements.store');
    Route::delete('shipping/settlements/{settlement}', [ShippingController::class, 'destroySettlement'])->name('shipping.settlements.destroy');
    Route::patch('orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');

    Route::resource('customers', CustomerController::class)->except('show');
    Route::resource('products', ProductController::class)->except('show');

    Route::get('stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('stock/receive', [StockController::class, 'form'])->defaults('mode', 'in')->name('stock.receive');
    Route::get('stock/count', [StockController::class, 'form'])->defaults('mode', 'count')->name('stock.count');
    Route::post('stock/{mode}', [StockController::class, 'store'])->whereIn('mode', ['in', 'count'])->name('stock.store');

    Route::resource('sizes', SizeSetController::class)->except('show')->parameters(['sizes' => 'sizeSet']);

    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('settings/brand', [SettingsController::class, 'brand'])->name('settings.brand');
    Route::put('settings/me', [SettingsController::class, 'me'])->name('settings.me');
    Route::put('settings/shop', [SettingsController::class, 'shop'])->name('settings.shop');
    Route::put('settings/whatsapp', [SettingsController::class, 'whatsapp'])->name('settings.whatsapp');
    Route::post('settings/whatsapp/test', [SettingsController::class, 'whatsappTest'])->middleware('throttle:6,1')->name('settings.whatsapp.test');
    Route::put('settings/password', [SettingsController::class, 'password'])->name('settings.password');
    Route::post('settings/team', [SettingsController::class, 'teamStore'])->name('settings.team.store');
    Route::delete('settings/team/{user}', [SettingsController::class, 'teamDestroy'])->name('settings.team.destroy');
    Route::post('settings/demo', [SettingsController::class, 'demo'])->name('settings.demo');
});
