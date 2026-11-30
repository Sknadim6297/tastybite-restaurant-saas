<?php

namespace App\Providers;

use App\Auth\RestaurantUserProvider;
use App\Auth\SuperAdminUserProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Ensure display helpers are always available (composer files autoload can lag behind OPcache/web SAPI).
        require_once app_path('helpers.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.tastybite');

        Auth::provider('super_admins', function ($app, array $config) {
            return new SuperAdminUserProvider($app['hash'], $config['model']);
        });

        Auth::provider('restaurant_users', function ($app, array $config) {
            return new RestaurantUserProvider($app['hash'], $config['model']);
        });

        View::composer('layouts.super-admin', function ($view): void {
            $view->with('superAdmin', Auth::guard('super_admin')->user());
        });
    }
}
