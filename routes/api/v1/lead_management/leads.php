<?php

use App\Http\Controllers\Api\V1\LeadManagement\LeadApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')
    ->prefix('leads')
    ->name('api.v1.leads.')
    ->group(function () {
        Route::get('/', [LeadApiController::class, 'index'])
            ->middleware('permission:leads.view_own|leads.view_team|leads.view_all')
            ->name('index');

        Route::get('/dashboard', [LeadApiController::class, 'dashboard'])
            ->middleware('permission:leads.view_own|leads.view_team|leads.view_all')
            ->name('dashboard');

        Route::get('/pipeline', [LeadApiController::class, 'pipeline'])
            ->middleware('permission:leads.view_own|leads.view_team|leads.view_all')
            ->name('pipeline');

        Route::get('/reports', [LeadApiController::class, 'reports'])
            ->middleware('permission:leads.reports.view')
            ->name('reports');

        Route::post('/', [LeadApiController::class, 'store'])
            ->middleware('permission:leads.create')
            ->name('store');

        Route::get('/{lead}', [LeadApiController::class, 'show'])
            ->whereNumber('lead')
            ->middleware('permission:leads.view_own|leads.view_team|leads.view_all')
            ->name('show');

        Route::put('/{lead}', [LeadApiController::class, 'update'])
            ->whereNumber('lead')
            ->middleware('permission:leads.edit_own|leads.edit_all')
            ->name('update');

        Route::post('/{lead}/assign', [LeadApiController::class, 'assign'])
            ->whereNumber('lead')
            ->middleware('permission:leads.assign')
            ->name('assign');

        Route::post('/{lead}/stage', [LeadApiController::class, 'changeStage'])
            ->whereNumber('lead')
            ->middleware('permission:leads.stage_change|leads.close|leads.reopen')
            ->name('stage');

        Route::post('/{lead}/activities', [LeadApiController::class, 'storeActivity'])
            ->whereNumber('lead')
            ->middleware('permission:leads.activity.manage')
            ->name('activities.store');

        Route::put('/{lead}/activities/{activity}', [LeadApiController::class, 'updateActivity'])
            ->whereNumber(['lead', 'activity'])
            ->middleware('permission:leads.activity.manage')
            ->name('activities.update');

        Route::post('/{lead}/follow-ups', [LeadApiController::class, 'storeFollowUp'])
            ->whereNumber('lead')
            ->middleware('permission:leads.followup.manage')
            ->name('follow-ups.store');

        Route::post('/{lead}/follow-ups/{followUp}/reschedule', [LeadApiController::class, 'rescheduleFollowUp'])
            ->whereNumber(['lead', 'followUp'])
            ->middleware('permission:leads.followup.manage')
            ->name('follow-ups.reschedule');

        Route::post('/{lead}/follow-ups/{followUp}/complete', [LeadApiController::class, 'completeFollowUp'])
            ->whereNumber(['lead', 'followUp'])
            ->middleware('permission:leads.followup.manage')
            ->name('follow-ups.complete');

        Route::post('/{lead}/follow-ups/{followUp}/cancel', [LeadApiController::class, 'cancelFollowUp'])
            ->whereNumber(['lead', 'followUp'])
            ->middleware('permission:leads.followup.manage')
            ->name('follow-ups.cancel');
    });

