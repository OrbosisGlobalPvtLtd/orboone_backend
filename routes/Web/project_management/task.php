<?php

use App\Http\Controllers\Web\ProjectManagement\TaskmanagementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'web.admin.access', 'module:project_management'])
    ->prefix('project-management')
    ->name('project_management.tasks.')
    ->group(function () {
        Route::get('/task_management', [TaskmanagementController::class, 'task_management'])
            ->name('index');

        Route::get('/task_detail/{id}', [TaskmanagementController::class, 'showDetail'])
            ->name('detail');

        Route::get('/add_task', [TaskmanagementController::class, 'store_task'])
            ->name('create');

        Route::post('/add_task', [TaskmanagementController::class, 'add_task'])
            ->name('store');

        Route::get('/edit_task/{id}', [TaskmanagementController::class, 'edit_task'])
            ->name('edit');

        Route::post('/update_task/{id}', [TaskmanagementController::class, 'update'])
            ->name('update');

        Route::post('/task/{id}/update_status', [TaskmanagementController::class, 'updateStatus'])
            ->name('update_status');

        Route::post('/task/{id}/comment', [TaskmanagementController::class, 'addComment'])
            ->name('add_comment');

        Route::delete('/delete_task/{id}', [TaskmanagementController::class, 'destroy'])
            ->name('destroy');

        Route::get('/task_print', [TaskmanagementController::class, 'task_print'])
            ->name('export');

        Route::get('/my-tasks', [TaskmanagementController::class, 'myTasks'])
            ->name('my');
    });

// Backward-compatible redirects from legacy /hrms/* task URLs
Route::middleware(['auth', 'web.admin.access'])
    ->prefix('hrms')
    ->group(function () {
        Route::redirect('/task_management', '/project-management/task_management', 301);
        Route::redirect('/task_detail/{id}', '/project-management/task_detail/{id}', 301);
        Route::redirect('/add_task', '/project-management/add_task', 301);
        Route::redirect('/edit_task/{id}', '/project-management/edit_task/{id}', 301);
        Route::redirect('/task_print', '/project-management/task_print', 301);
        Route::redirect('/my-tasks', '/project-management/my-tasks', 301);
    });
