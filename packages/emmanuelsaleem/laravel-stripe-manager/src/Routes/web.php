
<?php

use Illuminate\Support\Facades\Route;
use EmmanuelSaleem\LaravelStripeManager\Controllers\ProductController;
use EmmanuelSaleem\LaravelStripeManager\Controllers\CustomerController;
use EmmanuelSaleem\LaravelStripeManager\Controllers\SubscriptionController;

$config = config('stripe-manager.routes');

Route::group([
    'prefix' => $config['prefix'],
    'middleware' => $config['middleware'],
], function () {

    // Dashboard
    Route::get('/', function () {
        return view('stripe-manager::dashboard');
    })->name('stripe-manager.dashboard');

    // Products
    Route::resource('products', ProductController::class)->names([
        'index' => 'stripe-manager.products.index',
        'create' => 'stripe-manager.products.create',
        'store' => 'stripe-manager.products.store',
        'show' => 'stripe-manager.products.show',
        'edit' => 'stripe-manager.products.edit',
        'update' => 'stripe-manager.products.update',
        'destroy' => 'stripe-manager.products.destroy',
    ]);

    // Customers
    Route::resource('customers', CustomerController::class)->names([
        'index' => 'stripe-manager.customers.index',
        'create' => 'stripe-manager.customers.create',
        'store' => 'stripe-manager.customers.store',
        'show' => 'stripe-manager.customers.show',
    ]);

    Route::get('customers/{customer}/setup-payment', [CustomerController::class, 'setupPaymentMethod'])
        ->name('stripe-manager.customers.setup-payment');
    Route::post('customers/{customer}/payment-methods', [CustomerController::class, 'storePaymentMethod'])
        ->name('stripe-manager.customers.store-payment-method');
    Route::delete('customers/{customer}/payment-methods', [CustomerController::class, 'removePaymentMethod'])
        ->name('stripe-manager.customers.remove-payment-method');
    Route::patch('customers/{customer}/payment-methods/default', [CustomerController::class, 'setDefaultPaymentMethod'])
        ->name('stripe-manager.customers.set-default-payment-method');

    // Subscriptions
    Route::resource('subscriptions', SubscriptionController::class)->only(['index', 'create', 'store', 'show'])
        ->names([
            'index' => 'stripe-manager.subscriptions.index',
            'create' => 'stripe-manager.subscriptions.create',
            'store' => 'stripe-manager.subscriptions.store',
            'show' => 'stripe-manager.subscriptions.show',
        ]);

    Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])
        ->name('stripe-manager.subscriptions.cancel');
    Route::post('subscriptions/{subscription}/resume', [SubscriptionController::class, 'resume'])
        ->name('stripe-manager.subscriptions.resume');
});
