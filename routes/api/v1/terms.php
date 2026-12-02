<?php

use App\Http\Controllers\Api\V1\Terms\TermsAcceptanceApiC;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('terms')->name('api.terms.')->group(function () {
    Route::get('/current', [TermsAcceptanceApiC::class, 'current'])->name('current');
    Route::post('/accept', [TermsAcceptanceApiC::class, 'accept'])->name('accept');
});
