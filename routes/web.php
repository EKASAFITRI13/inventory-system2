<?php
// routes/web.php

use App\Http\Controllers\UserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// =======================
// 🔹 USER ROUTES (tanpa login khusus)
// =======================
Route::get('/', [UserController::class, 'showInfo'])->name('user.info');
Route::post('/user/info', [UserController::class, 'storeInfo'])->name('user.info.store');
Route::get('/items', [UserController::class, 'index'])->name('user.index');
Route::get('/cart', [UserController::class, 'cart'])->name('user.cart');
Route::post('/borrow', [UserController::class, 'borrowItems'])->name('user.borrow');
Route::get('/reset', [UserController::class, 'resetSession'])->name('user.reset');

// =======================
// 🔹 ADMIN AUTH ROUTES
// =======================
Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');

// =======================
// 🔹 ADMIN ROUTES (Login Required)
// =======================
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {

    // DASHBOARD
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // ITEM MANAGEMENT
    Route::get('/items', [AdminController::class, 'items'])->name('items');
    Route::post('/items', [AdminController::class, 'storeItem'])->name('items.store');
    Route::post('/items/{id}/stock', [AdminController::class, 'updateStock'])->name('items.stock');
    Route::delete('/items/{id}', [AdminController::class, 'deleteItem'])->name('items.delete'); // ✅ Tambahan baru

    // BORROWING MANAGEMENT
    Route::get('/borrowings', [AdminController::class, 'borrowings'])->name('borrowings');
    Route::post('/borrowings/{id}/return', [AdminController::class, 'returnItem'])->name('borrowings.return');
});

// =======================
// 🔹 OPTIONAL: REDIRECT AGAR LOGIN ADMIN KE DASHBOARD
// =======================
Route::get('/admin', function () {
    return redirect()->route('admin.dashboard');
});
