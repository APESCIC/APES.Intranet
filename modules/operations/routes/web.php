<?php

use App\Core\Access\AccessMatrix;
use Illuminate\Support\Facades\Route;
use Modules\Operations\Http\Controllers\Admin\FormBuilderController;
use Modules\Operations\Http\Controllers\Admin\SiteController;
use Modules\Operations\Http\Controllers\AvailabilityController;
use Modules\Operations\Http\Controllers\ChecklistController;
use Modules\Operations\Http\Controllers\ClockController;
use Modules\Operations\Http\Controllers\FormController;
use Modules\Operations\Http\Controllers\RotaController;
use Modules\Operations\Http\Controllers\ShiftRequestController;
use Modules\Operations\Http\Controllers\ShiftTemplateController;
use Modules\Operations\Http\Controllers\TaskController;
use Modules\Operations\Http\Controllers\TimesheetController;
use Modules\Operations\OperationsPermissions;

Route::middleware(['web', 'auth'])->group(function () {
    Route::middleware(['can:'.AccessMatrix::INTRANET_ACCESS, 'module:operations'])->prefix('operations')->name('operations.')->group(function () {
        Route::get('/rota', [RotaController::class, 'index'])->name('rota.index');
        Route::post('/rota/weeks', [RotaController::class, 'storeWeek'])->name('rota.weeks.store');
        Route::get('/rota/weeks/{week}', [RotaController::class, 'showWeek'])->name('rota.weeks.show');
        Route::get('/rota/weeks/{week}/export.csv', [RotaController::class, 'exportWeek'])->name('rota.weeks.export');
        Route::post('/rota/weeks/{week}/shifts', [RotaController::class, 'storeShift'])->name('rota.weeks.shifts.store');
        Route::post('/rota/weeks/{week}/copy', [RotaController::class, 'copyWeek'])->name('rota.weeks.copy');
        Route::post('/rota/weeks/{week}/copy-day', [RotaController::class, 'copyDay'])->name('rota.weeks.copy-day');
        Route::post('/rota/weeks/{week}/publish', [RotaController::class, 'publish'])->name('rota.weeks.publish');
        Route::patch('/rota/shifts/{shift}', [RotaController::class, 'updateShift'])->name('rota.shifts.update');
        Route::delete('/rota/shifts/{shift}', [RotaController::class, 'destroyShift'])->name('rota.shifts.destroy');

        Route::get('/rota/open', [ShiftRequestController::class, 'open'])->name('rota.open');
        Route::post('/rota/shifts/{shift}/claim', [ShiftRequestController::class, 'claim'])->name('rota.claim');
        Route::get('/rota/shifts/{shift}/swap', [ShiftRequestController::class, 'createSwap'])->name('rota.swap.create');
        Route::post('/rota/shifts/{shift}/swap', [ShiftRequestController::class, 'storeSwap'])->name('rota.swap.store');
        Route::get('/rota/requests', [ShiftRequestController::class, 'index'])->name('rota.requests.index');
        Route::post('/rota/requests/{shiftRequest}/decide', [ShiftRequestController::class, 'decide'])->name('rota.requests.decide');
        Route::post('/rota/requests/{shiftRequest}/cancel', [ShiftRequestController::class, 'cancel'])->name('rota.requests.cancel');

        Route::get('/rota/templates', [ShiftTemplateController::class, 'index'])->name('rota.templates.index');
        Route::post('/rota/templates', [ShiftTemplateController::class, 'store'])->name('rota.templates.store');
        Route::patch('/rota/templates/{template}', [ShiftTemplateController::class, 'update'])->name('rota.templates.update');
        Route::delete('/rota/templates/{template}', [ShiftTemplateController::class, 'destroy'])->name('rota.templates.destroy');

        Route::get('/clock', [ClockController::class, 'index'])->name('clock.index');
        Route::post('/clock/in', [ClockController::class, 'clockIn'])->name('clock.in');
        Route::post('/clock/out', [ClockController::class, 'clockOut'])->name('clock.out');
        Route::post('/clock/break/start', [ClockController::class, 'startBreak'])->name('clock.break.start');
        Route::post('/clock/break/end', [ClockController::class, 'endBreak'])->name('clock.break.end');
        Route::get('/clock/team', [ClockController::class, 'team'])->name('clock.team');
        Route::post('/clock/records/{record}/correct', [ClockController::class, 'correct'])->name('clock.correct');

        Route::middleware('can:'.OperationsPermissions::TIMESHEETS_USE)->group(function () {
            Route::get('/timesheets', [TimesheetController::class, 'index'])->name('timesheets.index');
            Route::post('/timesheets', [TimesheetController::class, 'build'])->name('timesheets.build');
            Route::get('/timesheets/review', [TimesheetController::class, 'review'])->name('timesheets.review');
            Route::get('/timesheets/{timesheet}', [TimesheetController::class, 'show'])->whereNumber('timesheet')->name('timesheets.show');
            Route::post('/timesheets/{timesheet}/submit', [TimesheetController::class, 'submit'])->name('timesheets.submit');
            Route::post('/timesheets/{timesheet}/decide', [TimesheetController::class, 'decide'])->name('timesheets.decide');
        });

        Route::middleware('can:'.OperationsPermissions::HOURS_EXPORT)->group(function () {
            Route::get('/timesheets/volunteer-hours', [TimesheetController::class, 'hours'])->name('timesheets.hours');
            Route::get('/timesheets/volunteer-hours.csv', [TimesheetController::class, 'hoursCsv'])->name('timesheets.hours.csv');
        });

        Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::get('/tasks/{task}', [TaskController::class, 'show'])->whereNumber('task')->name('tasks.show');
        Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
        Route::post('/tasks/{task}/comments', [TaskController::class, 'comment'])->name('tasks.comment');

        Route::get('/forms', [FormController::class, 'index'])->name('forms.index');
        Route::get('/forms/inbox', [FormController::class, 'inbox'])->name('forms.inbox');
        Route::get('/forms/submissions/{submission}', [FormController::class, 'submission'])->name('forms.submissions.show');
        Route::get('/forms/files/{answer}', [FormController::class, 'file'])->name('forms.files.show');
        Route::get('/forms/{form}', [FormController::class, 'show'])->whereNumber('form')->name('forms.show');
        Route::post('/forms/{form}', [FormController::class, 'submit'])->whereNumber('form')->name('forms.submit');

        Route::get('/checklists', [ChecklistController::class, 'index'])->name('checklists.index');
        Route::get('/checklists/templates', [ChecklistController::class, 'templates'])->name('checklists.templates.index');
        Route::post('/checklists/templates', [ChecklistController::class, 'storeTemplate'])->name('checklists.templates.store');
        Route::delete('/checklists/templates/{template}', [ChecklistController::class, 'retireTemplate'])->name('checklists.templates.destroy');
        Route::get('/checklists/runs/{run}', [ChecklistController::class, 'show'])->name('checklists.runs.show');
        Route::put('/checklists/runs/{run}', [ChecklistController::class, 'update'])->name('checklists.runs.update');
        Route::get('/checklists/photos/{item}', [ChecklistController::class, 'photo'])->name('checklists.photos.show');

        Route::get('/rota/availability', [AvailabilityController::class, 'index'])->name('rota.availability.index');
        Route::post('/rota/availability', [AvailabilityController::class, 'store'])->name('rota.availability.store');
        Route::delete('/rota/availability/{availability}', [AvailabilityController::class, 'destroy'])->name('rota.availability.destroy');
    });

    Route::middleware('module:operations')->prefix('admin/operations')->name('admin.operations.')->group(function () {
        Route::middleware('can:'.OperationsPermissions::SITES_MANAGE)->prefix('sites')->name('sites.')->group(function () {
            Route::get('/', fn () => redirect()->route('admin.organisation.index', ['type' => 'site'], 302))
                ->name('index');
            Route::post('/', [SiteController::class, 'store'])->name('store');
            Route::put('/{site}', [SiteController::class, 'update'])->name('update');
        });

        Route::middleware('can:'.OperationsPermissions::FORMS_MANAGE)->prefix('forms')->name('forms.')->group(function () {
            Route::get('/', [FormBuilderController::class, 'index'])->name('index');
            Route::post('/', [FormBuilderController::class, 'store'])->name('store');
            Route::get('/{form}', [FormBuilderController::class, 'show'])->name('show');
            Route::put('/{form}', [FormBuilderController::class, 'update'])->name('update');
            Route::post('/{form}/fields', [FormBuilderController::class, 'addField'])->name('fields.store');
            Route::delete('/{form}/fields/{field}', [FormBuilderController::class, 'removeField'])->name('fields.destroy');
            Route::post('/{form}/publish', [FormBuilderController::class, 'publish'])->name('publish');
            Route::get('/{form}/export.csv', [FormBuilderController::class, 'export'])->name('export');
        });
    });
});
