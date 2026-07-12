<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Use Bootstrap 5 pagination views across the app
        Paginator::useBootstrap();

        // Members and staff may be managed via {member}; admins never resolve (blocks IDOR)
        Route::bind('member', function (string $value): User {
            return User::whereIn('role', ['member', 'staff'])->findOrFail($value);
        });
    }
}
