<?php

use App\Http\Controllers\Web\LeadManagement\LeadController;
use Illuminate\Support\Facades\Route;

Route::prefix('lead-management')
    ->name('lead_management.')
    ->middleware(['auth', 'web.admin.access'])
    ->group(function () {
        Route::get('/leads', [LeadController::class, 'index'])
            ->middleware('permission:leads.view_own|leads.view_team|leads.view_all')
            ->name('leads.index');

        Route::get('/leads/export', [LeadController::class, 'export'])
            ->middleware('permission:leads.export')
            ->name('leads.export');

        Route::get('/dashboard', [LeadController::class, 'dashboard'])
            ->middleware('permission:leads.view_own|leads.view_team|leads.view_all')
            ->name('dashboard');

        Route::get('/pipeline', [LeadController::class, 'pipeline'])
            ->middleware('permission:leads.view_own|leads.view_team|leads.view_all')
            ->name('pipeline.index');

        Route::get('/pipeline/column/{stage}', [LeadController::class, 'pipelineColumn'])
            ->middleware('permission:leads.view_own|leads.view_team|leads.view_all')
            ->name('pipeline.column');

        Route::get('/reports', [LeadController::class, 'reports'])
            ->middleware('permission:leads.reports.view')
            ->name('reports.index');

        Route::get('/reports/export', [LeadController::class, 'exportReport'])
            ->middleware('permission:leads.export')
            ->name('reports.export');

        Route::get('/reports/pdf', [LeadController::class, 'exportReportPdf'])
            ->middleware('permission:leads.export')
            ->name('reports.pdf');

        Route::get('/my-leads', [LeadController::class, 'myLeads'])
            ->middleware('permission:leads.view_own|leads.view_team|leads.view_all')
            ->name('leads.my');

        Route::get('/follow-ups', [LeadController::class, 'followUps'])
            ->middleware('permission:leads.view_own|leads.view_team|leads.view_all')
            ->name('follow-ups.index');

        Route::get('/leads/create', [LeadController::class, 'create'])
            ->middleware('permission:leads.create')
            ->name('leads.create');

        Route::post('/leads/check-duplicates', [LeadController::class, 'checkDuplicates'])
            ->middleware('permission:leads.create|leads.edit_own|leads.edit_all')
            ->name('leads.check-duplicates');

        Route::post('/leads', [LeadController::class, 'store'])
            ->middleware('permission:leads.create')
            ->name('leads.store');

        Route::get('/leads/{lead}', [LeadController::class, 'show'])
            ->whereNumber('lead')
            ->middleware('permission:leads.view_own|leads.view_team|leads.view_all')
            ->missing(fn () => redirect()->route('lead_management.leads.index')->with('error', 'This lead has been archived or could not be found.'))
            ->name('leads.show');

        Route::get('/leads/{lead}/edit', [LeadController::class, 'edit'])
            ->whereNumber('lead')
            ->middleware('permission:leads.edit_own|leads.edit_all')
            ->missing(fn () => redirect()->route('lead_management.leads.index')->with('error', 'This lead has been archived or could not be found.'))
            ->name('leads.edit');

        Route::put('/leads/{lead}', [LeadController::class, 'update'])
            ->whereNumber('lead')
            ->middleware('permission:leads.edit_own|leads.edit_all')
            ->name('leads.update');

        Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])
            ->whereNumber('lead')
            ->middleware('permission:leads.archive')
            ->name('leads.destroy');

        Route::post('/leads/{lead}/assign', [LeadController::class, 'assign'])
            ->whereNumber('lead')
            ->middleware('permission:leads.assign')
            ->name('leads.assign');

        Route::post('/leads/{lead}/convert', [LeadController::class, 'convertToProject'])
            ->whereNumber('lead')
            ->middleware('permission:leads.convert_project')
            ->name('leads.convert');

        Route::post('/leads/{lead}/stage', [LeadController::class, 'changeStage'])
            ->whereNumber('lead')
            ->middleware('permission:leads.stage_change|leads.close|leads.reopen')
            ->name('leads.stage');

        Route::post('/leads/{lead}/activities', [LeadController::class, 'storeActivity'])
            ->whereNumber('lead')
            ->middleware('permission:leads.activity.manage')
            ->name('leads.activities.store');

        Route::put('/leads/{lead}/activities/{activity}', [LeadController::class, 'updateActivity'])
            ->whereNumber(['lead', 'activity'])
            ->middleware('permission:leads.activity.manage')
            ->name('leads.activities.update');

        Route::post('/leads/{lead}/follow-ups', [LeadController::class, 'storeFollowUp'])
            ->whereNumber('lead')
            ->middleware('permission:leads.followup.manage')
            ->name('leads.follow-ups.store');

        Route::post('/leads/{lead}/follow-ups/{followUp}/reschedule', [LeadController::class, 'rescheduleFollowUp'])
            ->whereNumber(['lead', 'followUp'])
            ->middleware('permission:leads.followup.manage')
            ->name('leads.follow-ups.reschedule');

        Route::post('/leads/{lead}/follow-ups/{followUp}/complete', [LeadController::class, 'completeFollowUp'])
            ->whereNumber(['lead', 'followUp'])
            ->middleware('permission:leads.followup.manage')
            ->name('leads.follow-ups.complete');

        Route::post('/leads/{lead}/follow-ups/{followUp}/cancel', [LeadController::class, 'cancelFollowUp'])
            ->whereNumber(['lead', 'followUp'])
            ->middleware('permission:leads.followup.manage')
            ->name('leads.follow-ups.cancel');
    });
