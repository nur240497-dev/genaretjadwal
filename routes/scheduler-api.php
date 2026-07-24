<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\\GenerateRuleSetController;
use App\Http\Controllers\Api\GenerateController;
use App\Http\Controllers\Api\ValidasiController;

Route::middleware('api')
    ->prefix('api')
    ->group(function () {
        // === GENERATE RULESET MANAGEMENT ===
        Route::prefix('generate-rulesets')->group(function () {
            Route::get('/', [GenerateRuleSetController::class, 'index'])
                ->name('rulesets.index');
            Route::get('/active', [GenerateRuleSetController::class, 'getActive'])
                ->name('rulesets.active');
            Route::post('/', [GenerateRuleSetController::class, 'store'])
                ->name('rulesets.store');
            Route::get('/{id}', [GenerateRuleSetController::class, 'show'])
                ->name('rulesets.show');
            Route::put('/{id}', [GenerateRuleSetController::class, 'update'])
                ->name('rulesets.update');
            Route::delete('/{id}', [GenerateRuleSetController::class, 'destroy'])
                ->name('rulesets.destroy');
        });

        // === GENERATE JADWAL ===
        Route::prefix('generate')->group(function () {
            Route::post('/start', [GenerateController::class, 'start'])
                ->name('generate.start');
            Route::get('/status/{generationId}', [GenerateController::class, 'status'])
                ->name('generate.status');
            Route::post('/stop/{generationId}', [GenerateController::class, 'stop'])
                ->name('generate.stop');
            Route::get('/result/{generationId}', [GenerateController::class, 'result'])
                ->name('generate.result');
        });

        // === VALIDASI JADWAL ===
        Route::prefix('validasi')->group(function () {
            Route::get('/', [ValidasiController::class, 'index'])
                ->name('validasi.index');
            Route::post('/check', [ValidasiController::class, 'check'])
                ->name('validasi.check');
            Route::get('/{jadwalId}', [ValidasiController::class, 'show'])
                ->name('validasi.show');
        });
    });
