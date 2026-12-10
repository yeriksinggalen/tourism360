<?php

use App\Http\Controllers\ItineraryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active', ...(app()->isLocal() ? [] : ['verified']), 'role:tourist'])
    ->prefix('rencana-perjalanan')->name('itineraries.')->group(function (): void {
        Route::get('/', [ItineraryController::class, 'index'])->name('index');
        Route::post('/', [ItineraryController::class, 'store'])->name('store');
        Route::get('/{itinerary}', [ItineraryController::class, 'show'])->whereNumber('itinerary')->name('show');
        Route::post('/{itinerary}/destinasi', [ItineraryController::class, 'addStop'])->whereNumber('itinerary')->name('stops.store');
        Route::delete('/{itinerary}/destinasi/{stop}', [ItineraryController::class, 'removeStop'])->whereNumber(['itinerary', 'stop'])->name('stops.destroy');
    });
