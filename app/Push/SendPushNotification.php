<?php

namespace App\Push;

use App\Models\PushSubscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use RuntimeException;

/**
 * Delivers one message to one browser. Logs and exception messages carry only the
 * subscription id, push-service host and HTTP status: never endpoints, keys or payloads.
 */
class SendPushNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public readonly int $subscriptionId,
        public readonly array $payload,
    ) {}

    public function handle(WebPush $webPush): void
    {
        $subscription = PushSubscription::with('user')->find($this->subscriptionId);

        if ($subscription === null) {
            return;
        }

        $user = $subscription->user;
        if ($user === null || ! $user->isMember() || ! $user->is_active) {
            return;
        }

        if (! $subscription->hasAllowedEndpoint()) {
            $this->log('warning', 'Push subscription removed: endpoint host not allowed', $subscription);
            $subscription->delete();

            return;
        }

        $report = $webPush->sendOneNotification(
            new Subscription(
                $subscription->endpoint,
                $subscription->public_key,
                $subscription->auth_token,
                $subscription->content_encoding,
            ),
            json_encode($this->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );

        if ($report->isSuccess()) {
            $subscription->forceFill(['last_used_at' => now()])->saveQuietly();

            return;
        }

        $status = $report->getResponse()?->getStatusCode();

        if ($report->isSubscriptionExpired()) {
            $this->log('info', 'Push subscription removed: expired', $subscription, $status);
            $subscription->delete();

            return;
        }

        if ($status === null || $status === 429 || $status >= 500) {
            throw new RuntimeException(
                "Temporary push delivery failure for subscription {$subscription->id} (host {$subscription->endpointHost()}, status ".($status ?? 'none').').'
            );
        }

        // Other 4xx (e.g. 400, 403 bad VAPID, 413) will not succeed on retry. The row is kept:
        // a VAPID misconfiguration must not wipe every subscription.
        $this->log('warning', 'Push delivery rejected', $subscription, $status);
    }

    private function log(string $level, string $message, PushSubscription $subscription, ?int $status = null): void
    {
        Log::log($level, $message, array_filter([
            'subscription_id' => $subscription->id,
            'host' => $subscription->endpointHost(),
            'status' => $status,
        ], fn ($value) => $value !== null));
    }
}
