<?php

namespace App\Push;

use App\Models\User;
use Closure;

class PushNotifier
{
    public function isConfigured(): bool
    {
        $vapid = config('services.webpush.vapid');

        return filled($vapid['subject'] ?? null)
            && filled($vapid['public_key'] ?? null)
            && filled($vapid['private_key'] ?? null);
    }

    /**
     * Queues one job per subscription, so a retry never re-sends to browsers that
     * already received the message. Inside a transaction, jobs are queued after commit.
     *
     * @param  Closure(string $locale): PushMessage  $message  Built once per device language.
     * @return int Number of queued deliveries.
     */
    public function notifyMember(User $user, Closure $message): int
    {
        if (! $this->isConfigured() || ! $user->isMember() || ! $user->is_active) {
            return 0;
        }

        $subscriptions = $user->pushSubscriptions()->get(['id', 'locale']);
        $fallback = config('app.locale');

        foreach ($subscriptions->groupBy(fn ($subscription) => $subscription->locale ?: $fallback) as $locale => $group) {
            $payload = $message((string) $locale)->toArray();

            foreach ($group as $subscription) {
                SendPushNotification::dispatch($subscription->id, $payload);
            }
        }

        return $subscriptions->count();
    }
}
