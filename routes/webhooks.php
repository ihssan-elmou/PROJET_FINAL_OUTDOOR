<?php

use App\Http\Controllers\WebhookPaiementController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// Appelé par YouCan Pay (pas de session ni de CSRF) : protégé par la signature.
Route::post('/webhooks/youcanpay', [WebhookPaiementController::class, 'youcanpay'])
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('webhooks.youcanpay');