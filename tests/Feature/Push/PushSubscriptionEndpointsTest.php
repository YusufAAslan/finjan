<?php

namespace Tests\Feature\Push;

use App\Models\PushSubscription;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\AuditTestCase;

class PushSubscriptionEndpointsTest extends AuditTestCase
{
    private const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/example-token';

    public function test_guest_cannot_subscribe_or_unsubscribe(): void
    {
        $this->postJson(route('member.push-subscriptions.store'), $this->payload())->assertUnauthorized();
        $this->deleteJson(route('member.push-subscriptions.destroy'), ['endpoint' => self::ENDPOINT])->assertUnauthorized();

        $this->assertSame(0, PushSubscription::count());
    }

    public function test_staff_admin_unverified_and_inactive_users_are_rejected(): void
    {
        $users = [
            $this->makeUser(['role' => 'staff']),
            $this->makeUser(['role' => 'admin']),
            $this->makeUser(['email_verified_at' => null]),
            $this->makeUser(['is_active' => false]),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)
                ->postJson(route('member.push-subscriptions.store'), $this->payload())
                ->assertForbidden();
            auth()->logout();
        }

        $this->assertSame(0, PushSubscription::count());
    }

    public function test_member_can_subscribe_and_keys_are_stored_encrypted(): void
    {
        $member = $this->makeUser();

        $response = $this->actingAs($member)
            ->withHeader('User-Agent', 'Mozilla/5.0 Test')
            ->postJson(route('member.push-subscriptions.store'), $this->payload())
            ->assertCreated()
            ->assertExactJson(['message' => __('push.subscribed')]);

        $this->assertStringNotContainsString('p256dh', $response->getContent());

        $subscription = $member->pushSubscriptions()->sole();
        $this->assertSame(self::ENDPOINT, $subscription->endpoint);
        $this->assertSame($this->p256dh(), $subscription->public_key);
        $this->assertSame('aes128gcm', $subscription->content_encoding);
        $this->assertSame('Mozilla/5.0 Test', $subscription->user_agent);

        $raw = DB::table('push_subscriptions')->where('id', $subscription->id)->first();
        $this->assertNotSame($this->p256dh(), $raw->public_key);
    }

    public function test_resubscribing_the_same_browser_updates_the_existing_row(): void
    {
        $member = $this->makeUser();
        $this->actingAs($member)->postJson(route('member.push-subscriptions.store'), $this->payload())->assertCreated();

        $this->actingAs($member)
            ->postJson(route('member.push-subscriptions.store'), $this->payload(['keys' => ['p256dh' => $this->p256dh(), 'auth' => 'bmV3LWF1dGgtc2VjcmV0']]))
            ->assertOk();

        $this->assertSame(1, PushSubscription::count());
        $this->assertSame('bmV3LWF1dGgtc2VjcmV0', $member->pushSubscriptions()->sole()->auth_token);
    }

    public function test_subscribing_an_endpoint_owned_by_another_member_moves_it(): void
    {
        $first = $this->makeUser();
        $second = $this->makeUser();

        $this->actingAs($first)->postJson(route('member.push-subscriptions.store'), $this->payload())->assertCreated();
        auth()->logout();
        $this->actingAs($second)->postJson(route('member.push-subscriptions.store'), $this->payload())->assertOk();

        $this->assertSame(1, PushSubscription::count());
        $this->assertSame(0, $first->pushSubscriptions()->count());
        $this->assertSame(1, $second->pushSubscriptions()->count());
    }

    public function test_member_can_unsubscribe_their_own_browser(): void
    {
        $member = $this->makeUser();
        $this->actingAs($member)->postJson(route('member.push-subscriptions.store'), $this->payload())->assertCreated();

        $this->actingAs($member)
            ->deleteJson(route('member.push-subscriptions.destroy'), ['endpoint' => self::ENDPOINT])
            ->assertNoContent();

        $this->assertSame(0, PushSubscription::count());
    }

    public function test_member_cannot_unsubscribe_another_members_browser(): void
    {
        $owner = $this->makeUser();
        $attacker = $this->makeUser();
        $this->actingAs($owner)->postJson(route('member.push-subscriptions.store'), $this->payload())->assertCreated();
        auth()->logout();

        $this->actingAs($attacker)
            ->deleteJson(route('member.push-subscriptions.destroy'), ['endpoint' => self::ENDPOINT])
            ->assertNoContent();

        $this->assertSame(1, $owner->pushSubscriptions()->count());
    }

    public function test_invalid_payloads_are_rejected(): void
    {
        $member = $this->makeUser();
        $invalid = [
            'not https' => [$this->payload(['endpoint' => 'http://fcm.googleapis.com/fcm/send/x']), 'endpoint'],
            'not a url' => [$this->payload(['endpoint' => 'not-a-url']), 'endpoint'],
            'too long' => [$this->payload(['endpoint' => 'https://push.example.com/'.str_repeat('a', 2048)]), 'endpoint'],
            'missing keys' => [$this->payload(['keys' => null]), 'keys'],
            'malformed p256dh' => [$this->payload(['keys' => ['p256dh' => '<script>', 'auth' => 'YXV0aA']]), 'keys.p256dh'],
            'oversized auth' => [$this->payload(['keys' => ['p256dh' => $this->p256dh(), 'auth' => str_repeat('a', 256)]]), 'keys.auth'],
            'unknown encoding' => [$this->payload(['contentEncoding' => 'gzip']), 'contentEncoding'],
        ];

        foreach ($invalid as $case => [$payload, $field]) {
            $response = $this->actingAs($member)->postJson(route('member.push-subscriptions.store'), $payload);

            $this->assertSame(422, $response->status(), "Case [{$case}] should be rejected.");
            $response->assertJsonValidationErrors($field);
        }

        $this->assertSame(0, PushSubscription::count());
    }

    public function test_long_user_agent_is_truncated(): void
    {
        $member = $this->makeUser();

        $this->actingAs($member)
            ->withHeader('User-Agent', str_repeat('x', 600))
            ->postJson(route('member.push-subscriptions.store'), $this->payload())
            ->assertCreated();

        $this->assertSame(512, Str::length($member->pushSubscriptions()->sole()->user_agent));
    }

    public function test_consent_copy_exists_in_both_languages_with_the_same_keys(): void
    {
        $english = require lang_path('en/push.php');
        $arabic = require lang_path('ar/push.php');

        $this->assertSame(array_keys(Arr::dot($english)), array_keys(Arr::dot($arabic)));
        $this->assertNotEmpty(Arr::dot($arabic)['consent.body']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'endpoint' => self::ENDPOINT,
            'expirationTime' => null,
            'keys' => ['p256dh' => $this->p256dh(), 'auth' => 'YXV0aC1zZWNyZXQ'],
        ], $overrides);
    }

    private function p256dh(): string
    {
        return 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM';
    }
}
