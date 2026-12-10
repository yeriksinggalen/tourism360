<?php

use App\Http\Controllers\ReservationController;
use App\Http\Controllers\VisitorFeedbackController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active', ...(app()->isLocal() ? [] : ['verified']), 'role:tourist'])->group(function (): void {
    Route::get('reservasi', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('destinasi/{destination:slug}/reservasi', [ReservationController::class, 'create'])->name('reservations.create');
    Route::post('destinasi/{destination:slug}/reservasi', [ReservationController::class, 'store'])->name('reservations.store');
    Route::get('reservasi/{booking}', [ReservationController::class, 'show'])->whereNumber('booking')->name('reservations.show');
    Route::post('reservasi/{booking}/simulasi-pembayaran', [ReservationController::class, 'simulatePayment'])->whereNumber('booking')->name('reservations.payment');
    Route::get('reservasi/{booking}/tiket/{ticket}/qr', [ReservationController::class, 'qr'])->whereNumber(['booking', 'ticket'])->name('reservations.qr');
    Route::post('reservasi/{booking}/ulasan', [VisitorFeedbackController::class, 'review'])->whereNumber('booking')->middleware('throttle:12,1')->name('reservations.reviews.store');
    Route::post('destinasi/{destination:slug}/masukan', [VisitorFeedbackController::class, 'complaint'])->middleware('throttle:12,1')->name('destinations.complaints.store');
});
