<?php

use App\Core\Access\AccessMatrix;
use Illuminate\Support\Facades\Route;
use Modules\Agreements\Http\Controllers\AgreementRegisterController;
use Modules\Agreements\Http\Controllers\LegalRegisterController;
use Modules\Agreements\Http\Controllers\MyAgreementsController;

Route::middleware(['web', 'auth', 'can:'.AccessMatrix::INTRANET_ACCESS, 'module:agreements'])
    ->prefix('agreements')
    ->name('agreements.')
    ->group(function (): void {
        Route::get('/mine', MyAgreementsController::class)->name('mine');

        Route::middleware(['can:'.AccessMatrix::LEGAL_ACCESS, 'fresh-signin'])->group(function (): void {
            Route::get('/register', [AgreementRegisterController::class, 'index'])->name('register.index');
            Route::get('/register/export', [AgreementRegisterController::class, 'export'])->name('register.export');
            Route::get('/legal', [LegalRegisterController::class, 'index'])->name('legal.index');
            Route::post('/legal', [LegalRegisterController::class, 'store'])->name('legal.store');
            Route::get('/{agreement}/pdf', [AgreementRegisterController::class, 'pdf'])->whereNumber('agreement')->name('files.pdf');
        });
    });
