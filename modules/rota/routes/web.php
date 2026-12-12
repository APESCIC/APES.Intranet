<?php

use App\Core\Access\AccessMatrix;
use Illuminate\Support\Facades\Route;
use Modules\Rota\Http\Controllers\AvailabilityController;
use Modules\Rota\Http\Controllers\RosterController;
use Modules\Rota\Http\Controllers\RotaArchiveController;
use Modules\Rota\Http\Controllers\RotaController;
use Modules\Rota\Http\Controllers\ShiftRequestController;
use Modules\Rota\Http\Controllers\ShiftTemplateController;

Route::middleware(['web', 'auth'])->group(function () {
    Route::middleware(['can:'.AccessMatrix::INTRANET_ACCESS, 'module:rota'])->prefix('rota')->name('rota.')->group(function () {
        Route::get('/', [RotaController::class, 'index'])->name('index');
        Route::get('/calendar', [RotaController::class, 'calendar'])->name('calendar');
        Route::post('/weeks', [RotaController::class, 'storeWeek'])->name('weeks.store');
        Route::get('/weeks/{week}', [RotaController::class, 'showWeek'])->name('weeks.show');
        Route::get('/weeks/{week}/export.csv', [RotaController::class, 'exportWeek'])->name('weeks.export');
        Route::post('/weeks/{week}/shifts', [RotaController::class, 'storeShift'])->name('weeks.shifts.store');
        Route::post('/weeks/{week}/copy', [RotaController::class, 'copyWeek'])->name('weeks.copy');
        Route::post('/weeks/{week}/copy-day', [RotaController::class, 'copyDay'])->name('weeks.copy-day');
        Route::post('/weeks/{week}/publish', [RotaController::class, 'publish'])->name('weeks.publish');
        Route::post('/weeks/{week}/archive', [RotaArchiveController::class, 'archiveWeek'])->name('weeks.archive');
        Route::post('/weeks/archive-range', [RotaArchiveController::class, 'archiveRange'])->name('weeks.archive-range');
        Route::post('/weeks/archive-site', [RotaArchiveController::class, 'archiveSite'])->name('weeks.archive-site');
        Route::post('/weeks/{week}/restore', [RotaArchiveController::class, 'restoreWeek'])->whereNumber('week')->name('weeks.restore');
        Route::patch('/shifts/{shift}', [RotaController::class, 'updateShift'])->name('shifts.update');
        Route::delete('/shifts/{shift}', [RotaController::class, 'destroyShift'])->name('shifts.destroy');

        Route::get('/open', [ShiftRequestController::class, 'open'])->name('open');
        Route::post('/shifts/{shift}/claim', [ShiftRequestController::class, 'claim'])->name('claim');
        Route::get('/shifts/{shift}/swap', [ShiftRequestController::class, 'createSwap'])->name('swap.create');
        Route::post('/shifts/{shift}/swap', [ShiftRequestController::class, 'storeSwap'])->name('swap.store');
        Route::get('/requests', [ShiftRequestController::class, 'index'])->name('requests.index');
        Route::post('/requests/{shiftRequest}/decide', [ShiftRequestController::class, 'decide'])->name('requests.decide');
        Route::post('/requests/{shiftRequest}/cancel', [ShiftRequestController::class, 'cancel'])->name('requests.cancel');

        Route::get('/templates', [ShiftTemplateController::class, 'index'])->name('templates.index');
        Route::post('/templates', [ShiftTemplateController::class, 'store'])->name('templates.store');
        Route::patch('/templates/{template}', [ShiftTemplateController::class, 'update'])->name('templates.update');
        Route::delete('/templates/{template}', [ShiftTemplateController::class, 'destroy'])->name('templates.destroy');

        Route::get('/availability', [AvailabilityController::class, 'index'])->name('availability.index');
        Route::post('/availability', [AvailabilityController::class, 'store'])->name('availability.store');
        Route::delete('/availability/{availability}', [AvailabilityController::class, 'destroy'])->name('availability.destroy');

        Route::get('/rosters', [RosterController::class, 'index'])->name('rosters.index');
        Route::get('/rosters/{roster}', [RosterController::class, 'show'])->name('rosters.show');
        Route::post('/rosters/{roster}/members', [RosterController::class, 'storeMember'])->name('rosters.members.store');
        Route::delete('/rosters/{roster}/members/{member}', [RosterController::class, 'destroyMember'])->name('rosters.members.destroy');
    });
});
