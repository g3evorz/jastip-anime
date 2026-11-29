<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('products.index');
    })->name('home');

    // Katalog & detail produk (bisa diakses user login)
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');

    // Khusus penjual: tambah produk & terima pembelian
    Route::middleware(['role:penjual'])->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::patch('/orders/{id}/terima', [OrderController::class, 'terima'])->name('orders.terima');
    });

    // Detail produk (diletakkan setelah /products/create agar "create" tidak dianggap {id})
    Route::get('/products/{id}', [ProductController::class, 'show'])->name('products.show');

    // Pesanan & beli produk
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/products/{productId}/orders', [OrderController::class, 'store'])
        ->middleware(['role:pembeli'])
        ->name('orders.store');
});
