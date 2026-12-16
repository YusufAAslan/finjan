<?php

namespace App\Providers;

use App\AI\AssistantModel;
use App\AI\ClaudeAssistantModel;
use App\Models\Order;
use App\Models\User;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Minishlink\WebPush\WebPush;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Resolved only by the queued push job; requires all three VAPID values (see PushNotifier).
        $this->app->bind(WebPush::class, function (): WebPush {
            $vapid = config('services.webpush.vapid');

            return new WebPush(
                ['VAPID' => [
                    'subject' => $vapid['subject'],
                    'publicKey' => $vapid['public_key'],
                    'privateKey' => $vapid['private_key'],
                ]],
                ['TTL' => config('services.webpush.ttl'), 'urgency' => 'normal'],
                // Stays well inside the worker's --timeout=30; redirects off so a push service can't bounce the request elsewhere.
                new GuzzleClient(['timeout' => 10, 'connect_timeout' => 5, 'allow_redirects' => false]),
            );
        });

        // "Ask Finjan" menu assistant. The SDK client is built lazily, so this costs nothing while ANTHROPIC_API_KEY is empty.
        $this->app->bind(AssistantModel::class, fn (): AssistantModel => new ClaudeAssistantModel(
            apiKey: config('services.anthropic.key'),
            model: config('services.anthropic.model'),
            // A customer is waiting on the page: fail fast rather than hang.
            requestOptions: ['timeout' => 25.0, 'maxRetries' => 1],
        ));
    }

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
