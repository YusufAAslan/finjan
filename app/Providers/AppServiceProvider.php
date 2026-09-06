<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if (config('app.env') !== 'local') {
        URL::forceScheme('https');
    }
        // Use Bootstrap 5 pagination views across the app
        Paginator::useBootstrap();

        // Loyalty members only — staff are managed separately by admins
        Route::bind('member', function (string $value): User {
            return User::where('role', 'member')->findOrFail($value);
        });

        Route::bind('staff', function (string $value): User {
            return User::where('role', 'staff')->findOrFail($value);
        });

        // Refund routes only resolve completed sales (blocks pending/cancelled IDOR)
        Route::bind('order', function (string $value): Order {
            return Order::query()->completedSales()->findOrFail($value);
        });
    }
}
