<?php

namespace App\Push;

use App\Models\User;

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
     * @return int Number of queued deliveries.
     */
    public function notifyMember(User $user, PushMessage $message): int
    {
        if (! $this->isConfigured() || ! $user->isMember() || ! $user->is_active) {
            return 0;
        }

        $ids = $user->pushSubscriptions()->pluck('id');

        foreach ($ids as $id) {
            SendPushNotification::dispatch($id, $message->toArray());
        }

        return $ids->count();
    }
}
