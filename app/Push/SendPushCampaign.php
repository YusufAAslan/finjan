<?php

namespace App\Push;

use App\Models\PushCampaign;
use App\Models\PushSubscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Fans a confirmed campaign out into one SendPushNotification job per device.
 * Always on the database queue: bulk work must never run inside a web request,
 * even while QUEUE_CONNECTION is still `sync`.
 */
class SendPushCampaign implements ShouldQueue
{
    use Queueable;

    /** A re-run after a partial fan-out would duplicate deliveries, so it is never retried. */
    public int $tries = 1;

    public function __construct(public readonly int $campaignId)
    {
        $this->onConnection('database');
    }

    public function handle(): void
    {
        $campaign = PushCampaign::find($this->campaignId);

        if ($campaign === null || $campaign->status !== PushCampaign::QUEUED) {
            return;
        }

        $fallback = (string) config('app.locale');
        $messages = [];
        $count = 0;

        PushSubscription::query()
            ->deliverable()
            ->select(['id', 'locale'])
            ->chunkById(500, function ($subscriptions) use ($campaign, $fallback, &$messages, &$count): void {
                foreach ($subscriptions as $subscription) {
                    $locale = $subscription->locale ?: $fallback;
                    $messages[$locale] ??= $campaign->messageFor($locale)->toArray();

                    SendPushNotification::dispatch($subscription->id, $messages[$locale])->onConnection('database');
                    $count++;
                }
            });

        $campaign->forceFill([
            'status' => PushCampaign::SENT,
            'recipients_count' => $count,
            'sent_at' => now(),
        ])->save();
    }

    public function failed(?Throwable $exception): void
    {
        PushCampaign::query()
            ->whereKey($this->campaignId)
            ->where('status', PushCampaign::QUEUED)
            ->update(['status' => PushCampaign::FAILED]);
    }
}
