<?php

use Illuminate\Support\Facades\Route;
use EmmanuelSaleem\LaravelStripeManager\Controllers\WebhookController;

// Stripe webhook route - must be accessible without authentication
Route::post('/stripe/webhook', [WebhookController::class, 'handle'])
    ->name('stripe-manager.webhook')
    ->middleware(['api']);
