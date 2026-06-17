<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::get('/products',      [ProductController::class, 'index'])->name('api.products.index');
Route::get('/products/{id}', [ProductController::class, 'show'])
    ->whereNumber('id')
    ->name('api.products.show');

Route::post('/orders', [OrderController::class, 'store'])->name('api.orders.store');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::middleware('role:admin')->group(function () {
        Route::post('/products',        [ProductController::class, 'store'])->name('api.products.store');
        Route::put('/products/{id}',    [ProductController::class, 'update'])->whereNumber('id')->name('api.products.update');
        Route::patch('/products/{id}',  [ProductController::class, 'update'])->whereNumber('id');
        Route::delete('/products/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->name('api.products.destroy');

        Route::get('/orders',      [OrderController::class, 'index'])->name('api.orders.index');
        Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('api.orders.show');
    });
});
