<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrap();

        Password::defaults(function () {
            return $this->app->isProduction()
                ? Password::min(8)->mixedCase()->numbers()
                : Password::min(8);
        });

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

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
