<?php

namespace Tests\Feature\Push;

use App\Models\PushSubscription;
use App\Models\User;
use App\Push\PushMessage;
use App\Push\PushNotifier;
use App\Push\SendPushNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Minishlink\WebPush\WebPush;
use RuntimeException;
use Tests\AuditTestCase;
use Tests\Fixtures\Push\FakeWebPush;

class PushSendingTest extends AuditTestCase
{
    private const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/secret-endpoint-token';

    private FakeWebPush $webPush;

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
    }

    public function test_message_payload_matches_the_service_worker_contract(): void
    {
        $this->assertSame(
            ['title' => 'نقاط جديدة', 'body' => '+10', 'url' => '/member/points', 'tag' => 'points-1', 'lang' => 'ar', 'dir' => 'rtl'],
            (new PushMessage('نقاط جديدة', '+10', '/member/points', 'points-1', 'ar'))->toArray(),
        );
        $this->assertSame(['title' => 'Hi'], (new PushMessage('Hi'))->toArray());
    }

    public function test_notifier_queues_one_job_per_subscription(): void
    {
        Queue::fake();
        $member = $this->makeUser();
        $first = $this->subscribe($member);
        $second = $this->subscribe($member, self::ENDPOINT.'-2');
        $this->subscribe($this->makeUser(), self::ENDPOINT.'-other');

        $queued = app(PushNotifier::class)->notifyMember($member, fn () => new PushMessage('Hello', 'World'));

        $this->assertSame(2, $queued);
        Queue::assertPushed(SendPushNotification::class, 2);
        foreach ([$first, $second] as $subscription) {
            Queue::assertPushed(SendPushNotification::class, fn (SendPushNotification $job) => $job->subscriptionId === $subscription->id
                && $job->payload === ['title' => 'Hello', 'body' => 'World']);
        }
    }

    public function test_notifier_queues_nothing_when_not_configured_or_not_an_active_member(): void
    {
        Queue::fake();
        $inactive = $this->makeUser(['is_active' => false]);
        $staff = $this->makeUser(['role' => 'staff']);
        $member = $this->makeUser();
        foreach ([$inactive, $staff, $member] as $i => $user) {
            $this->subscribe($user, self::ENDPOINT."-{$i}");
        }

        $notifier = app(PushNotifier::class);
        $this->assertSame(0, $notifier->notifyMember($inactive, fn () => new PushMessage('x')));
        $this->assertSame(0, $notifier->notifyMember($staff, fn () => new PushMessage('x')));

        config(['services.webpush.vapid.private_key' => null]);
        $this->assertFalse($notifier->isConfigured());
        $this->assertSame(0, $notifier->notifyMember($member, fn () => new PushMessage('x')));

        Queue::assertNothingPushed();
    }

    public function test_successful_delivery_sends_decrypted_keys_and_records_last_use(): void
    {
        $subscription = $this->subscribe($this->makeUser());

        $this->runJob($subscription, ['title' => 'نقاط', 'url' => '/member/points']);

        $this->assertCount(1, $this->webPush->sent);
        $sent = $this->webPush->sent[0];
        $this->assertSame(self::ENDPOINT, $sent['subscription']->getEndpoint());
        $this->assertSame('p256dh-key', $sent['subscription']->getPublicKey());
        $this->assertSame('auth-secret', $sent['subscription']->getAuthToken());
        $this->assertSame('{"title":"نقاط","url":"/member/points"}', $sent['payload']);
        $this->assertNotNull($subscription->fresh()->last_used_at);
    }

    public function test_expired_subscriptions_are_deleted(): void
    {
        foreach ([404, 410] as $status) {
            $this->webPush->status = $status;
            $subscription = $this->subscribe($this->makeUser(), self::ENDPOINT."-{$status}");

            $this->runJob($subscription);

            $this->assertNull($subscription->fresh(), "Status {$status} should delete the subscription.");
        }
    }

    public function test_temporary_failures_throw_for_retry_and_keep_the_subscription(): void
    {
        foreach ([500, 503, 429, null] as $status) {
            $this->webPush->status = $status;
            $subscription = $this->subscribe($this->makeUser(), self::ENDPOINT.'-'.($status ?? 'net'));

            try {
                $this->runJob($subscription);
                $this->fail('Expected a retryable exception for status '.($status ?? 'none'));
            } catch (RuntimeException $e) {
                $this->assertStringNotContainsString('secret-endpoint-token', $e->getMessage());
                $this->assertStringContainsString('fcm.googleapis.com', $e->getMessage());
            }

            $this->assertNotNull($subscription->fresh());
        }

        $job = new SendPushNotification(1, []);
        $this->assertSame(3, $job->tries);
        $this->assertSame(10, $job->backoff);
    }

    public function test_permanent_rejection_keeps_the_subscription_and_logs_without_secrets(): void
    {
        Log::spy();
        $this->webPush->status = 403;
        $subscription = $this->subscribe($this->makeUser());

        $this->runJob($subscription);

        $this->assertNotNull($subscription->fresh());
        Log::shouldHaveReceived('log')->once()->withArgs(fn ($level, $message, $context) => $level === 'warning'
            && $context === ['subscription_id' => $subscription->id, 'host' => 'fcm.googleapis.com', 'status' => 403]);
    }

    public function test_endpoints_outside_known_push_services_are_deleted_without_sending(): void
    {
        $blocked = [
            'https://evil.example.com/push',
            'http://fcm.googleapis.com/fcm/send/x',
            'https://fcm.googleapis.com.attacker.test/x',
            'https://notfcm.googleapis.com/x',
            'https://127.0.0.1/x',
        ];

        foreach ($blocked as $endpoint) {
            $subscription = $this->subscribe($this->makeUser(), $endpoint);
            $this->runJob($subscription);
            $this->assertNull($subscription->fresh(), "{$endpoint} should be rejected.");
        }

        $this->assertSame([], $this->webPush->sent);
    }

    public function test_known_push_service_subdomains_are_allowed(): void
    {
        foreach ([
            'https://updates.push.services.mozilla.com/wpush/v2/x',
            'https://wns2-par02p.notify.windows.com/w/?token=x',
            'https://web.push.apple.com/x',
        ] as $endpoint) {
            $subscription = new PushSubscription(['endpoint' => $endpoint]);
            $this->assertTrue($subscription->hasAllowedEndpoint(), $endpoint);
        }
    }

    public function test_nothing_is_sent_for_deleted_subscriptions_or_inactive_owners(): void
    {
        $this->runJobById(999999);

        $owner = $this->makeUser();
        $subscription = $this->subscribe($owner);
        $owner->is_active = false;
        $owner->save();
        $this->runJob($subscription);

        $this->assertSame([], $this->webPush->sent);
        $this->assertNotNull($subscription->fresh());
    }

    public function test_container_builds_the_client_from_vapid_config(): void
    {
        $this->app->forgetInstance(WebPush::class);
        $base64url = fn (string $bytes) => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
        config(['services.webpush.vapid' => [
            'subject' => 'https://finjan.test',
            'public_key' => $base64url("\x04".random_bytes(64)),
            'private_key' => $base64url(random_bytes(32)),
        ]]);

        $this->assertInstanceOf(WebPush::class, app(WebPush::class));
        $this->assertNotInstanceOf(FakeWebPush::class, app(WebPush::class));
    }

    private function runJob(PushSubscription $subscription, array $payload = ['title' => 'Test']): void
    {
        $this->runJobById($subscription->id, $payload);
    }

    private function runJobById(int $id, array $payload = ['title' => 'Test']): void
    {
        (new SendPushNotification($id, $payload))->handle($this->webPush);
    }

    private function subscribe(User $user, string $endpoint = self::ENDPOINT): PushSubscription
    {
        $subscription = new PushSubscription([
            'endpoint' => $endpoint,
            'public_key' => 'p256dh-key',
            'auth_token' => 'auth-secret',
        ]);
        $subscription->user_id = $user->id;
        $subscription->save();

        return $subscription;
    }
}
