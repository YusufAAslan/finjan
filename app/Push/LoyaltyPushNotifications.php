<?php

namespace App\Push;

use App\Models\LoyaltyPointsHistory;
use Illuminate\Support\Facades\DB;

/**
 * Push messages for loyalty-points changes. Call right after the history row is created,
 * inside the same transaction: nothing is queued unless that transaction commits, and a
 * push failure is reported without affecting the points change.
 */
class LoyaltyPushNotifications
{
    public function __construct(private readonly PushNotifier $notifier) {}

    public function pointsEarned(LoyaltyPointsHistory $entry): void
    {
        $this->notify($entry, 'earned');
    }

    public function pointsAdjusted(LoyaltyPointsHistory $entry): void
    {
        $this->notify($entry, $entry->points >= 0 ? 'added' : 'deducted');
    }

    public function pointsReversed(LoyaltyPointsHistory $entry): void
    {
        $this->notify($entry, 'reversed');
    }

    private function notify(LoyaltyPointsHistory $entry, string $event): void
    {
        $replace = [
            'points' => abs((int) $entry->points),
            'balance' => (int) $entry->balance_after,
            'number' => $entry->order_id,
        ];

        DB::afterCommit(function () use ($entry, $event, $replace): void {
            rescue(function () use ($entry, $event, $replace): void {
                $member = $entry->user()->first();
                if ($member === null) {
                    return;
                }

                $this->notifier->notifyMember($member, fn (string $locale) => new PushMessage(
                    title: __("push.events.{$event}.title", $replace, $locale),
                    body: __("push.events.{$event}.body", $replace, $locale),
                    url: '/member/points',
                    // Same tag per history row: a repeated delivery replaces the notification instead of stacking.
                    tag: "points-{$entry->id}",
                    lang: $locale,
                ));
            });
        });
    }
}
