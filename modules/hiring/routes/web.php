<?php

use Illuminate\Support\Facades\Route;
use Modules\Hiring\HiringPermissions;
use Modules\Hiring\Http\Controllers\ApplicationController;
use Modules\Hiring\Http\Controllers\ImportController;
use Modules\Hiring\Http\Controllers\VacancyController;

Route::middleware(['web', 'auth', 'can:'.HiringPermissions::ACCESS, 'module:hiring'])
    ->prefix('hiring')
    ->name('hiring.')
    ->group(function () {
        Route::get('/vacancies', [VacancyController::class, 'index'])->name('vacancies.index');
        Route::get('/vacancies/create', [VacancyController::class, 'create'])->name('vacancies.create');
        Route::post('/vacancies', [VacancyController::class, 'store'])->name('vacancies.store');
        Route::get('/vacancies/{vacancy}', [VacancyController::class, 'show'])->whereNumber('vacancy')->name('vacancies.show');
        Route::post('/vacancies/{vacancy}/close', [VacancyController::class, 'close'])->whereNumber('vacancy')->name('vacancies.close');

        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/vacancies/{vacancy}/applications/create', [ApplicationController::class, 'create'])->whereNumber('vacancy')->name('applications.create');
        Route::post('/vacancies/{vacancy}/applications', [ApplicationController::class, 'store'])->whereNumber('vacancy')->name('applications.store');
        Route::get('/applications/{application}', [ApplicationController::class, 'show'])->whereNumber('application')->name('applications.show');
        Route::post('/applications/{application}/stage', [ApplicationController::class, 'moveStage'])->whereNumber('application')->name('applications.stage');
        Route::post('/applications/{application}/accept-offer', [ApplicationController::class, 'acceptOffer'])->whereNumber('application')->name('applications.accept-offer');
        Route::post('/applications/{application}/notes', [ApplicationController::class, 'storeNote'])->whereNumber('application')->name('applications.notes');
        Route::post('/applications/{application}/interviews', [ApplicationController::class, 'storeInterview'])->whereNumber('application')->name('applications.interviews');

        Route::get('/import', [ImportController::class, 'index'])->name('import.index');
        Route::post('/import/sync', [ImportController::class, 'importFromFixture'])->name('import.sync');
        Route::post('/import/csv', [ImportController::class, 'importCsv'])->name('import.csv');
    });
