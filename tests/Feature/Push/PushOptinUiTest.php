<?php

namespace Tests\Feature\Push;

use App\Models\PushSubscription;
use App\Models\User;
use Tests\AuditTestCase;

class PushOptinUiTest extends AuditTestCase
{
    private const PUBLIC_KEY = 'BTestPublicKey_value';

    private const PRIVATE_KEY = 'test-private-key-must-never-render';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.webpush.vapid.public_key' => self::PUBLIC_KEY,
            'services.webpush.vapid.private_key' => self::PRIVATE_KEY,
        ]);
    }

    public function test_member_dashboard_renders_the_opt_in_card_with_the_public_key_only(): void
    {
        $this->actingAs($this->makeUser())
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('id="pushOptin"', false)
            ->assertSee('data-vapid-public-key="'.self::PUBLIC_KEY.'"', false)
            ->assertSee(route('member.push-subscriptions.store'), false)
            ->assertSee(__('push.consent.body'))
            ->assertDontSee(self::PRIVATE_KEY);
    }

    public function test_card_lists_only_the_members_own_endpoint_hashes(): void
    {
        $member = $this->makeUser();
        $other = $this->makeUser();
        $own = $this->subscribe($member, 'https://push.example.com/own');
        $foreign = $this->subscribe($other, 'https://push.example.com/foreign');

        $this->actingAs($member)
            ->get(route('member.dashboard'))
            ->assertSee($own->endpoint_hash)
            ->assertDontSee($foreign->endpoint_hash)
            ->assertDontSee('https://push.example.com/own');
    }

    public function test_card_is_not_rendered_without_a_configured_public_key(): void
    {
        config(['services.webpush.vapid.public_key' => null]);

        $this->actingAs($this->makeUser())
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertDontSee('id="pushOptin"', false);
    }

    public function test_logout_forms_clean_up_push_only_for_members(): void
    {
        $this->actingAs($this->makeUser())
            ->get(route('member.dashboard'))
            ->assertSee('data-push-logout', false);

        $this->actingAs($this->makeUser())
            ->get(route('home'))
            ->assertSee('data-push-logout', false);

        auth()->logout();

        $this->actingAs($this->makeUser(['role' => 'staff']))
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-push-logout', false);
    }

    private function subscribe(User $user, string $endpoint): PushSubscription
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
