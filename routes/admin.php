<?php

use App\Http\Controllers\Admin\TableauDeBordController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', '2fa', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [TableauDeBordController::class, 'index'])->name('tableau');
});