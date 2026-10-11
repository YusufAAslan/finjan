<?php

namespace Tests\Feature\Push;

use App\Models\LoyaltyPointsHistory;
use App\Models\PushSubscription;
use App\Models\User;
use App\Sales\LoyaltyPointsService;
use App\Sales\PaymentRefundService;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\WebPush;
use RuntimeException;
use Tests\AuditTestCase;
use Tests\Fixtures\Push\FakeWebPush;

/** Uses the sync queue (phpunit.xml), so deliveries reach the fake client immediately after commit. */
class LoyaltyPushEventsTest extends AuditTestCase
{
    private FakeWebPush $webPush;

    private User $member;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.webpush.vapid' => [
            'subject' => 'https://finjan.test',
            'public_key' => 'test-public',
            'private_key' => 'test-private',
        ]]);

        $this->webPush = new FakeWebPush;
        $this->app->instance(WebPush::class, $this->webPush);

        $this->member = $this->makeUser();
        $this->staff = $this->makeUser(['role' => 'staff']);
        $this->subscribe($this->member, 'https://fcm.googleapis.com/fcm/send/ar-device', 'ar');
        $this->subscribe($this->member, 'https://updates.push.services.mozilla.com/wpush/v2/en-device', 'en');
    }

    public function test_purchase_points_notify_every_device_in_its_language(): void
    {
        $order = $this->makeCompletedOrder($this->staff, $this->makeProduct(), 2, customer: $this->member);
        $entry = LoyaltyPointsHistory::query()->where('order_id', $order->id)->where('type', 'earned')->sole();

        $payloads = $this->sentPayloads();
        $this->assertCount(2, $payloads);
        $this->assertSame([
            'title' => __('push.events.earned.title', ['points' => $entry->points], 'ar'),
            'body' => __('push.events.earned.body', ['number' => $order->id, 'balance' => $entry->balance_after], 'ar'),
            'url' => '/member/points',
            'tag' => "points-{$entry->id}",
            'lang' => 'ar',
            'dir' => 'rtl',
        ], $payloads['ar-device']);
        $this->assertSame('en', $payloads['en-device']['lang']);
        $this->assertStringContainsString("Order #{$order->id}", $payloads['en-device']['body']);
    }

    public function test_awarding_the_same_order_twice_notifies_once(): void
    {
        $order = $this->makeCompletedOrder($this->staff, $this->makeProduct(), 1, customer: $this->member);

        app(LoyaltyPointsService::class)->awardForCompletedOrder($order->fresh(['items']));

        $this->assertCount(2, $this->webPush->sent);
    }

    public function test_nothing_is_sent_when_the_transaction_rolls_back(): void
    {
        $order = $this->makePendingOrder($this->staff, $this->makeProduct(), 1, customerId: $this->member->id);

        try {
            DB::transaction(function () use ($order): void {
                app(LoyaltyPointsService::class)->awardForCompletedOrder($order->fresh(['items']));
                throw new RuntimeException('Simulated checkout failure');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, LoyaltyPointsHistory::query()->where('order_id', $order->id)->count());
        $this->assertSame([], $this->webPush->sent);
    }

    public function test_admin_adjustments_notify_added_and_deducted(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.members.points', $this->member), ['points' => 50, 'operation' => 'add'])
            ->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.members.points', $this->member), ['points' => 20, 'operation' => 'deduct'])
            ->assertSessionHas('success');

        $titles = array_column(array_map(fn ($sent) => json_decode($sent['payload'], true), $this->webPush->sent), 'title');
        $this->assertSame([
            __('push.events.added.title', ['points' => 50], 'ar'),
            __('push.events.added.title', ['points' => 50], 'en'),
            __('push.events.deducted.title', ['points' => 20], 'ar'),
            __('push.events.deducted.title', ['points' => 20], 'en'),
        ], $titles);
    }

    public function test_full_refund_notifies_points_reversed(): void
    {
        $order = $this->makeCompletedOrder($this->staff, $this->makeProduct(), 3, customer: $this->member);
        $this->webPush->sent = [];

        app(PaymentRefundService::class)->refund($order->payments->first(), (float) $order->total_amount);

        $reversal = LoyaltyPointsHistory::query()->where('order_id', $order->id)->where('type', 'adjusted')->sole();
        $payloads = $this->sentPayloads();
        $this->assertCount(2, $payloads);
        $this->assertSame(__('push.events.reversed.title', ['points' => 3], 'en'), $payloads['en-device']['title']);
        $this->assertSame("points-{$reversal->id}", $payloads['ar-device']['tag']);
    }

    public function test_partial_refund_sends_nothing(): void
    {
        $order = $this->makeCompletedOrder($this->staff, $this->makeProduct(), 2, customer: $this->member);
        $this->webPush->sent = [];

        app(PaymentRefundService::class)->refund($order->payments->first(), 1.0);

        $this->assertSame([], $this->webPush->sent);
    }

    public function test_push_failures_never_undo_the_points_change(): void
    {
        $this->webPush->status = 503;
        $admin = $this->makeUser(['role' => 'admin']);

        $order = $this->makeCompletedOrder($this->staff, $this->makeProduct(), 2, customer: $this->member);
        $this->actingAs($admin)->post(route('admin.members.points', $this->member), ['points' => 5, 'operation' => 'add'])
            ->assertSessionHas('success');

        $this->assertSame(1, LoyaltyPointsHistory::query()->where('order_id', $order->id)->where('type', 'earned')->count());
        $this->assertSame(2 * (int) config('business.loyalty_points_per_product', 1) + 5, $this->member->fresh()->points_balance);
        $this->assertCount(2, PushSubscription::all());
    }

    public function test_subscribing_records_the_device_language(): void
    {
        $other = $this->makeUser();

        $this->actingAs($other)
            ->withSession(['locale' => 'en'])
            ->postJson(route('member.push-subscriptions.store'), [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/new-device',
                'keys' => ['p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM', 'auth' => 'YXV0aC1zZWNyZXQ'],
            ])
            ->assertCreated();

        $this->assertSame('en', $other->pushSubscriptions()->sole()->locale);
    }

    /** @return array<string, array> Payloads keyed by the last endpoint path segment. */
    private function sentPayloads(): array
    {
        $payloads = [];
        foreach ($this->webPush->sent as $sent) {
            $payloads[basename($sent['subscription']->getEndpoint())] = json_decode($sent['payload'], true);
        }

        return $payloads;
    }

    private function subscribe(User $user, string $endpoint, string $locale): void
    {
        $subscription = new PushSubscription([
            'endpoint' => $endpoint,
            'public_key' => 'p256dh-key',
            'auth_token' => 'auth-secret',
            'locale' => $locale,
        ]);
        $subscription->user_id = $user->id;
        $subscription->save();
    }
}
