<?php

use App\Http\Controllers\EvaluationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
    Route::get('/reservations/{reservation}/evaluer', [EvaluationController::class, 'create'])->name('evaluations.create');
    Route::post('/reservations/{reservation}/evaluer', [EvaluationController::class, 'store'])->name('evaluations.store');
});