<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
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

    Route::patch('/orders/{id}/batalkan', [OrderController::class, 'batalkan'])
        ->middleware(['role:pembeli'])
        ->name('orders.batalkan');

    Route::patch('/orders/{id}/selesai', [OrderController::class, 'selesai'])
        ->middleware(['role:pembeli'])
        ->name('orders.selesai');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');

    Route::middleware(['role:penjual'])->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{id}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{id}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{id}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::patch('/orders/{id}/terima', [OrderController::class, 'terima'])->name('orders.terima');
        Route::patch('/orders/{id}/tolak', [OrderController::class, 'tolak'])->name('orders.tolak');
    });

    Route::middleware(['role:pembeli'])->group(function () {
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
        Route::post('/cart/{productId}', [CartController::class, 'add'])->name('cart.add');
        Route::patch('/cart/{productId}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/cart/{productId}', [CartController::class, 'remove'])->name('cart.remove');
    });

    Route::get('/products/{id}', [ProductController::class, 'show'])->name('products.show');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/products/{productId}/orders', [OrderController::class, 'store'])
        ->middleware(['role:pembeli'])
        ->name('orders.store');
});
