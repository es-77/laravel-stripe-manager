<?php

namespace EmmanuelSaleem\LaravelStripeManager;

use Illuminate\Support\ServiceProvider;

class StripeManagerServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/stripe-manager.php', 'stripe-manager'
        );
    }

    public function boot()
    {
        $this->loadRoutesFrom(__DIR__.'/Routes/web.php');
        $this->loadViewsFrom(__DIR__.'/Views', 'stripe-manager');
        $this->loadMigrationsFrom(__DIR__.'/Migrations');
        
        $this->publishes([
            __DIR__.'/../config/stripe-manager.php' => config_path('stripe-manager.php'),
        ], 'config');

        $this->publishes([
            __DIR__.'/Views' => resource_path('views/vendor/stripe-manager'),
        ], 'views');
    }
}