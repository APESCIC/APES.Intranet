<?php

use App\Core\Access\AccessMatrix;
use Illuminate\Support\Facades\Route;
use Modules\Agreements\Http\Controllers\AgreementRegisterController;
use Modules\Agreements\Http\Controllers\AgreementSigningController;
use Modules\Agreements\Http\Controllers\AgreementTemplateController;
use Modules\Agreements\Http\Controllers\LegalRegisterController;
use Modules\Agreements\Http\Controllers\MyAgreementsController;
use Modules\Agreements\Http\Controllers\OfficialPolicyFileController;

Route::middleware(['web', 'auth', 'can:'.AccessMatrix::INTRANET_ACCESS, 'module:agreements'])
    ->prefix('agreements')
    ->name('agreements.')
    ->group(function (): void {
        Route::get('/mine', MyAgreementsController::class)->name('mine');
        Route::get('/{agreement}/sign', [AgreementSigningController::class, 'show'])->whereNumber('agreement')->name('sign.show');
        Route::post('/{agreement}/sign', [AgreementSigningController::class, 'storeSignature'])->whereNumber('agreement')->name('sign.store');

        Route::middleware(['fresh-signin'])->group(function (): void {
            Route::get('/policies', [OfficialPolicyFileController::class, 'index'])->name('policies.index');
            Route::get('/policies/{officialPolicyFile}/download', [OfficialPolicyFileController::class, 'download'])->whereNumber('officialPolicyFile')->name('policies.download');
        });

        Route::middleware(['can:'.AccessMatrix::LEGAL_ACCESS, 'fresh-signin'])->group(function (): void {
            Route::get('/register', [AgreementRegisterController::class, 'index'])->name('register.index');
            Route::get('/register/export', [AgreementRegisterController::class, 'export'])->name('register.export');
            Route::get('/send', [AgreementSigningController::class, 'create'])->name('signing.create');
            Route::post('/send', [AgreementSigningController::class, 'store'])->name('signing.store');
            Route::get('/legal', [LegalRegisterController::class, 'index'])->name('legal.index');
            Route::post('/legal', [LegalRegisterController::class, 'store'])->name('legal.store');
            Route::get('/templates', [AgreementTemplateController::class, 'index'])->name('templates.index');
            Route::get('/templates/{template}', [AgreementTemplateController::class, 'show'])->name('templates.show')->whereNumber('template');
            Route::get('/templates/{template}/versions/new', [AgreementTemplateController::class, 'create'])->name('templates.create-version')->whereNumber('template');
            Route::post('/templates/{template}/versions', [AgreementTemplateController::class, 'store'])->name('templates.store-version')->whereNumber('template');
            Route::post('/policies', [OfficialPolicyFileController::class, 'store'])->name('policies.store');
            Route::post('/policies/{officialPolicyFile}/replace', [OfficialPolicyFileController::class, 'replace'])->whereNumber('officialPolicyFile')->name('policies.replace');
            Route::post('/policies/{officialPolicyFile}/withdraw', [OfficialPolicyFileController::class, 'withdraw'])->whereNumber('officialPolicyFile')->name('policies.withdraw');
            Route::get('/{agreement}/pdf', [AgreementRegisterController::class, 'pdf'])->whereNumber('agreement')->name('files.pdf');
            Route::get('/{agreement}/audit', [AgreementRegisterController::class, 'auditEvidence'])->whereNumber('agreement')->name('files.audit');
        });
    });
