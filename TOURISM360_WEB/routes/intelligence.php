<?php

use App\Http\Controllers\Intelligence\AnalyticsController;
use App\Http\Controllers\Intelligence\CapacityController;
use App\Http\Controllers\Intelligence\RecommendationController;
use Illuminate\Support\Facades\Route;

$workspaceMiddleware = ['auth', 'active', ...(app()->isLocal() ? [] : ['verified'])];

Route::prefix('monitoring-kapasitas')->name('capacity.')
    ->middleware([...$workspaceMiddleware, 'role:destination_manager'])
    ->group(function (): void {
        Route::get('/', [CapacityController::class, 'index'])->name('index');
        Route::get('{destination:slug}', [CapacityController::class, 'show'])->name('show');
        Route::post('{destination:slug}/pembacaan', [CapacityController::class, 'store'])->name('readings.store');
        Route::patch('{destination:slug}/peringatan/{alert}', [CapacityController::class, 'updateAlert'])
            ->whereNumber('alert')->name('alerts.update');
    });

Route::prefix('analitik')->name('analytics.')
    ->middleware([...$workspaceMiddleware, 'role:data_analyst'])
    ->group(function (): void {
        Route::get('/', [AnalyticsController::class, 'index'])->name('index');
        Route::post('laporan', [AnalyticsController::class, 'store'])->name('store');
        Route::get('laporan/{report}', [AnalyticsController::class, 'show'])->whereNumber('report')->name('show');
        Route::get('ekspor', [AnalyticsController::class, 'export'])->name('export');
    });

Route::get('rekomendasi', RecommendationController::class)->name('recommendations.index');
