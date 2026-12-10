<?php

use App\Enums\RoleName;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardExportController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PublicDestinationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicDestinationController::class, 'home'])->name('home');
Route::get('/destinasi', [PublicDestinationController::class, 'index'])->name('destinations.index');
Route::get('/destinasi/{destination:slug}', [PublicDestinationController::class, 'show'])->name('destinations.show');
Route::post('/bahasa', [LocaleController::class, 'update'])->middleware('throttle:30,1')->name('locale.update');

Route::get('/dashboard', DashboardController::class)
    ->middleware([
        'auth',
        'active',
        ...(app()->isLocal() ? [] : ['verified']),
        'role:'.implode(',', array_column(RoleName::cases(), 'value')),
    ])
    ->name('dashboard');

Route::get('/dashboard/ekspor/{format}', DashboardExportController::class)
    ->whereIn('format', ['pdf', 'docx', 'xlsx'])
    ->middleware([
        'auth',
        'active',
        ...(app()->isLocal() ? [] : ['verified']),
        'role:'.implode(',', array_column(RoleName::cases(), 'value')),
    ])
    ->name('dashboard.export');

require __DIR__.'/settings.php';
require __DIR__.'/reservations.php';
require __DIR__.'/itineraries.php';
require __DIR__.'/operations.php';
require __DIR__.'/learning.php';
require __DIR__.'/intelligence.php';
