<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MenuSettingController;
use App\Http\Controllers\Admin\TableSessionController;
use App\Http\Controllers\TableAccessController;
use App\Http\Controllers\Admin\OperationController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\HostApprovalController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SessionStateController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Admin\WaiterCallController as AdminWaiterCallController;
use App\Http\Controllers\WaiterCallController;
use App\Http\Controllers\Admin\RestaurantSettingController;
use App\Http\Controllers\Admin\SessionArchiveController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductOptionController;

Route::redirect('/', '/menu');
Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');

Route::get('/m/{table_uuid}', [TableAccessController::class, 'show'])->name('table.access.show');
Route::post('/m/{table_uuid}/verify', [TableAccessController::class, 'verify'])->middleware('throttle:table-join')->name('table.access.verify');
Route::post('/m/{table_uuid}/join', [TableAccessController::class, 'join'])->middleware('throttle:table-join')->name('table.access.join');
Route::get('/api/session/join-status', [TableAccessController::class, 'joinStatus'])->name('api.session.join-status');
Route::post('/payments/iyzico/callback', [PaymentController::class, 'iyzicoCallback'])->name('payments.iyzico.callback');

Route::middleware('guest')->group(function () {
    Route::get('/panel', [LoginController::class, 'create'])->name('panel');
    Route::post('/panel', [LoginController::class, 'store'])->name('panel.store');
});

Route::middleware('table.session')->prefix('api')->group(function () {
    Route::get('/session/state', [SessionStateController::class, 'show'])->name('api.session.state');

    Route::post('/cart/items', [CartController::class, 'store'])->name('api.cart.items.store');
    Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->name('api.cart.items.update');
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->name('api.cart.items.destroy');

    Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:table-order')->name('api.orders.store');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('api.orders.cancel');

    Route::get('/host/pending-guests', [HostApprovalController::class, 'pending'])->name('api.host.pending-guests');
    Route::post('/host/guests/{guest}/decide', [HostApprovalController::class, 'decide'])->name('api.host.guests.decide');

    Route::get('/bill/summary', [PaymentController::class, 'summary'])->name('api.bill.summary');
    Route::post('/payments/initiate', [PaymentController::class, 'initiate'])->name('api.payments.initiate');
    Route::post('/payments/{payment}/callback', [PaymentController::class, 'callback'])->name('api.payments.callback');

    Route::post('/waiter-calls', [WaiterCallController::class, 'store'])->name('api.waiter-calls.store');
});

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/menu-settings', [MenuSettingController::class, 'edit'])->name('settings.edit');
    Route::put('/menu-settings', [MenuSettingController::class, 'update'])->name('settings.update');
    Route::get('/restaurant-settings', [RestaurantSettingController::class, 'edit'])->name('restaurant.edit');
    Route::put('/restaurant-settings', [RestaurantSettingController::class, 'update'])->name('restaurant.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::patch('/categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/products/{product}/options', [ProductOptionController::class, 'store'])->name('products.options.store');
    Route::delete('/products/{product}/options/{option}', [ProductOptionController::class, 'destroy'])->name('products.options.destroy');
    Route::get('/qr-code', [QrCodeController::class, 'index'])->name('qr.index');
    Route::get('/qr-code/download', [QrCodeController::class, 'download'])->name('qr.download');
    Route::put('/qr-code', [QrCodeController::class, 'update'])->name('qr.update');
    Route::get('/operations', [OperationController::class, 'index'])->name('operations.index');
    Route::get('/operations/state', [OperationController::class, 'state'])->name('operations.state');
    Route::get('/sessions', [SessionArchiveController::class, 'index'])->name('sessions.index');
    Route::get('/sessions/{session}', [SessionArchiveController::class, 'show'])->name('sessions.show');
    Route::get('/tables', [TableController::class, 'index'])->name('tables.index');
    Route::get('/tables/print-qrs', [TableController::class, 'printQrs'])->name('tables.print-qrs');
    Route::post('/tables', [TableController::class, 'store'])->name('tables.store');
    Route::put('/tables/{table}', [TableController::class, 'update'])->name('tables.update');
    Route::delete('/tables/{table}', [TableController::class, 'destroy'])->name('tables.destroy');
    Route::get('/tables/{table}/qr', [OperationController::class, 'tableQr'])->name('tables.qr');
    Route::post('/tables/{table}/open-session', [TableSessionController::class, 'open'])->name('tables.open-session');
    Route::post('/table-sessions/{session}/approve', [TableSessionController::class, 'approve'])->name('table-sessions.approve');
    Route::post('/table-sessions/{session}/reject', [TableSessionController::class, 'reject'])->name('table-sessions.reject');
    Route::post('/table-sessions/{session}/close', [TableSessionController::class, 'close'])->name('table-sessions.close');
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');

    Route::patch('/payments/{payment}/confirm', [AdminPaymentController::class, 'confirm'])->name('payments.confirm');
    Route::patch('/waiter-calls/{waiterCall}/status', [AdminWaiterCallController::class, 'updateStatus'])->name('waiter-calls.status');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
