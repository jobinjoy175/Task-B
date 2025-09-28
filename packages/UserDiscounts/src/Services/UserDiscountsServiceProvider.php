<?php

namespace Acme\UserDiscounts;

use Illuminate\Support\ServiceProvider;

class UserDiscountsServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/user-discounts.php', 'user-discounts');
    }

    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/user-discounts.php' => config_path('user-discounts.php'),
            ], 'config');

            $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        }

        $this->app->singleton(DiscountManager::class, function ($app) {
            return new DiscountManager();
        });
    }
}