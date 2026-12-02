<?php

use App\Http\Controllers\Web\Terms\TermsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/terms-and-conditions', [TermsController::class, 'show'])->name('terms.show');
    Route::post('/terms-and-conditions/accept', [TermsController::class, 'accept'])->name('terms.accept');
});

Route::middleware(['auth', 'web.admin.access'])->prefix('settings/company-terms')->name('terms.')->group(function () {
    Route::get('/', [TermsController::class, 'adminIndex'])->name('admin');
    Route::put('/update/{terms}', [TermsController::class, 'updateActive'])->name('update');
    Route::post('/drafts', [TermsController::class, 'createDraft'])->name('drafts.store');
    Route::put('/drafts/{terms}', [TermsController::class, 'updateDraft'])->name('drafts.update');
    Route::post('/drafts/{terms}/publish', [TermsController::class, 'publishDraft'])->name('drafts.publish');
    Route::delete('/delete/{terms}', [TermsController::class, 'destroyVersion'])->name('destroy');
});
