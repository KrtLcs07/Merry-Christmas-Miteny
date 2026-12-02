<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RevelationController;
use App\Http\Controllers\SellerController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware(['auth', 'active'])->name('logout');

Route::middleware(['auth', 'active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/codes', [AdminController::class, 'codes'])->name('codes');
    Route::post('/codes/preview', [AdminController::class, 'createPreview'])->name('preview.create');
    Route::get('/codes/preview/{preview}', [AdminController::class, 'preview'])->name('preview');
    Route::post('/codes/preview/{preview}/confirm', [AdminController::class, 'confirmPreview'])->name('preview.confirm');
    Route::get('/batches/{batch}/download', [AdminController::class, 'downloadBatch'])->name('batches.download');
    Route::get('/codes/{code}', [AdminController::class, 'showCode'])->name('code');
    Route::post('/codes/{code}/revoke', [AdminController::class, 'revoke'])->name('code.revoke');
    Route::get('/scan', [AdminController::class, 'scanPage'])->name('scan');
    Route::post('/scan', [AdminController::class, 'scan'])->name('scan.lookup');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users', [AdminController::class, 'createUser'])->name('users.create');
    Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::post('/users/{user}/toggle', [AdminController::class, 'toggleUser'])->name('users.toggle');
    Route::put('/users/{user}/password', [AdminController::class, 'resetUserPassword'])->name('users.password');
    Route::get('/security-passwords', [AdminController::class, 'security'])->name('security');
    Route::put('/security-passwords', [AdminController::class, 'saveSecurityPasswords'])->name('security.save');
    Route::get('/audit', [AdminController::class, 'auditLogs'])->name('audit');
    Route::post('/sales/{sale}/revelation', [RevelationController::class, 'request'])->name('revelation.request');
    Route::get('/revelation/{revelation}', [RevelationController::class, 'show'])->name('revelation');
    Route::post('/revelation/{revelation}/cancel', [RevelationController::class, 'cancel'])->name('revelation.cancel');
    Route::post('/revelation/{revelation}', [RevelationController::class, 'validateSlot'])->middleware('throttle:20,1')->name('revelation.validate');
});

Route::middleware(['auth', 'active', 'role:vendeur'])->prefix('seller')->name('seller.')->group(function () {
    Route::get('/', [SellerController::class, 'dashboard'])->name('dashboard');
    Route::get('/sale', [SellerController::class, 'salePage'])->name('sale');
    Route::post('/scan', [SellerController::class, 'scan'])->middleware('throttle:30,1')->name('scan');
    Route::get('/sale/{code}/confirm', [SellerController::class, 'confirmPage'])->name('confirm');
    Route::post('/sale/{code}', [SellerController::class, 'sell'])->middleware('throttle:10,1')->name('sell');
    Route::get('/sales', [SellerController::class, 'sales'])->name('sales');
});
