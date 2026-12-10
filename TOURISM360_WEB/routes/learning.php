<?php

use App\Http\Controllers\Learning\LecturerController;
use App\Http\Controllers\Learning\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active', ...(app()->isLocal() ? [] : ['verified'])])
    ->prefix('laboratorium')
    ->name('learning.')
    ->group(function (): void {
        Route::middleware('role:lecturer')->prefix('dosen')->name('lecturer.')->group(function (): void {
            Route::get('/', [LecturerController::class, 'index'])->name('index');
            Route::get('/kasus/baru', [LecturerController::class, 'create'])->name('create');
            Route::post('/kasus', [LecturerController::class, 'store'])->name('store');
            Route::get('/kasus/{caseId}', [LecturerController::class, 'show'])->whereNumber('caseId')->name('show');
            Route::post('/kasus/{caseId}/dataset', [LecturerController::class, 'addDataset'])->whereNumber('caseId')->name('dataset');
            Route::post('/kasus/{caseId}/publikasi', [LecturerController::class, 'publish'])->whereNumber('caseId')->name('publish');
            Route::post('/kasus/{caseId}/arsip', [LecturerController::class, 'archive'])->whereNumber('caseId')->name('archive');
            Route::get('/penilaian/{submissionId}', [LecturerController::class, 'review'])->whereNumber('submissionId')->name('review');
            Route::post('/penilaian/{submissionId}', [LecturerController::class, 'assess'])->whereNumber('submissionId')->name('assess');
            Route::get('/penilaian/{submissionId}/ekspor', [LecturerController::class, 'export'])->whereNumber('submissionId')->name('export');
        });

        Route::middleware('role:student')->prefix('mahasiswa')->name('student.')->group(function (): void {
            Route::get('/', [StudentController::class, 'index'])->name('index');
            Route::get('/skenario/{scenarioId}', [StudentController::class, 'scenario'])->whereNumber('scenarioId')->name('scenario');
            Route::post('/skenario/{scenarioId}', [StudentController::class, 'run'])->whereNumber('scenarioId')->name('run');
            Route::get('/simulasi/{runId}', [StudentController::class, 'show'])->whereNumber('runId')->name('show');
            Route::post('/simulasi/{runId}/solusi', [StudentController::class, 'submit'])->whereNumber('runId')->name('submit');
        });
    });
