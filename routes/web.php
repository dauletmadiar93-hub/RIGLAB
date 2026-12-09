<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\BuilderController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/catalog', [StoreController::class, 'catalog'])->name('catalog');
Route::get('/products/{product}', [StoreController::class, 'product'])->name('products.show');
Route::get('/builder', [BuilderController::class, 'show'])->name('builder');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});
Route::middleware('auth')->group(function () {
    Route::get('/account', [StoreController::class, 'account'])->name('account');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/cart', [CartController::class, 'index'])->name('cart');
    Route::post('/cart/products/{product}', [CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/items/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::post('/builder/cart', [BuilderController::class, 'toCart'])->name('builder.cart');
    Route::post('/builds', [BuilderController::class, 'save'])->name('builds.store');
    Route::get('/builds/{build}', [BuilderController::class, 'load'])->name('builds.load');
    Route::post('/builds/{build}/delete', [BuilderController::class, 'destroy'])->name('builds.destroy');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
});
