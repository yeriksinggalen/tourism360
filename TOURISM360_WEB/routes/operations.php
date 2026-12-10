<?php

use App\Http\Controllers\Operations\AdminController;
use App\Http\Controllers\Operations\BusinessController;
use App\Http\Controllers\Operations\DestinationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active', ...(app()->isLocal() ? [] : ['verified'])])->name('operations.')->group(function (): void {
    Route::prefix('usaha')->name('business.')->middleware('role:business_owner')->group(function (): void {
        Route::get('/', [BusinessController::class, 'index'])->name('index');
        Route::get('layanan/baru', [BusinessController::class, 'createProduct'])->name('products.create');
        Route::post('layanan', [BusinessController::class, 'storeProduct'])->name('products.store');
        Route::get('layanan/{product}/edit', [BusinessController::class, 'editProduct'])->whereNumber('product')->name('products.edit');
        Route::put('layanan/{product}', [BusinessController::class, 'updateProduct'])->whereNumber('product')->name('products.update');
        Route::get('jadwal/baru', [BusinessController::class, 'createSlot'])->name('slots.create');
        Route::post('jadwal', [BusinessController::class, 'storeSlot'])->name('slots.store');
        Route::get('jadwal/{slot}/edit', [BusinessController::class, 'editSlot'])->whereNumber('slot')->name('slots.edit');
        Route::put('jadwal/{slot}', [BusinessController::class, 'updateSlot'])->whereNumber('slot')->name('slots.update');
        Route::get('pesanan/{booking}', [BusinessController::class, 'showOrder'])->whereNumber('booking')->name('orders.show');
        Route::post('pesanan/{booking}/check-in', [BusinessController::class, 'checkIn'])->whereNumber('booking')->middleware('throttle:30,1')->name('orders.check-in');
    });

    Route::prefix('pengelolaan/destinasi')->name('destinations.')->middleware('role:destination_manager')->group(function (): void {
        Route::get('/', [DestinationController::class, 'index'])->name('index');
        Route::get('{destination}/edit', [DestinationController::class, 'edit'])->name('edit');
        Route::put('{destination}', [DestinationController::class, 'update'])->name('update');
        Route::patch('{destination}/keluhan/{complaint}', [DestinationController::class, 'updateComplaint'])->whereNumber('complaint')->name('complaints.update');
        Route::post('{destination}/tur', [DestinationController::class, 'storeTour'])->name('tours.store');
        Route::delete('{destination}/tur/{tour}', [DestinationController::class, 'deleteTour'])->whereNumber('tour')->name('tours.destroy');
        Route::post('{destination}/risiko', [DestinationController::class, 'storeRisk'])->name('risks.store');
        Route::post('{destination}/pengumuman', [DestinationController::class, 'storeNotice'])->name('notices.store');
        Route::patch('{destination}/pengumuman/{notice}', [DestinationController::class, 'updateNotice'])->whereNumber('notice')->name('notices.update');
    });

    Route::prefix('administrasi')->name('admin.')->middleware('role:super_admin')->group(function (): void {
        Route::get('/', [AdminController::class, 'index'])->name('index');

        Route::middleware(app()->environment('local', 'testing') ? [] : ['password.confirm'])->group(function (): void {
            Route::get('akun/{user}', [AdminController::class, 'edit'])->whereNumber('user')->name('users.edit');
            Route::patch('akun/{user}', [AdminController::class, 'update'])->whereNumber('user')->name('users.update');
            Route::post('akun/{user}/penugasan', [AdminController::class, 'assign'])->whereNumber('user')->name('users.assign');
            Route::delete('akun/{user}/penugasan/{assignment}', [AdminController::class, 'revoke'])->whereNumber(['user', 'assignment'])->name('users.revoke');
            Route::get('destinasi/baru', [AdminController::class, 'createDestination'])->name('destinations.create');
            Route::post('destinasi', [AdminController::class, 'storeDestination'])->name('destinations.store');
        });
    });
});
