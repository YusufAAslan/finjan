<?php

namespace Tests\Feature\Push;

use App\Models\PushCampaign;
use App\Models\PushSubscription;
use App\Models\User;
use App\Push\SendPushCampaign;
use App\Push\SendPushNotification;
use Illuminate\Support\Facades\Queue;
use Tests\AuditTestCase;

class PushCampaignTest extends AuditTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.webpush.vapid' => [
            'subject' => 'https://finjan.test',
            'public_key' => 'test-public',
            'private_key' => 'test-private',
        ]]);

        $this->admin = $this->makeUser(['role' => 'admin']);
    }

    public function test_staff_and_guests_cannot_reach_any_campaign_route(): void
    {
        $campaign = $this->draft();
        $routes = [
            ['get', route('admin.push-campaigns.index')],
            ['get', route('admin.push-campaigns.create')],
            ['post', route('admin.push-campaigns.store')],
            ['get', route('admin.push-campaigns.show', $campaign)],
            ['post', route('admin.push-campaigns.send', $campaign)],
            ['delete', route('admin.push-campaigns.destroy', $campaign)],
        ];

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('login'));
        }

        $staff = $this->makeUser(['role' => 'staff']);
        foreach ($routes as [$method, $url]) {
            $this->actingAs($staff)->{$method}($url, ['confirm' => '1', 'expected_devices' => 0])->assertForbidden();
        }

        $this->actingAs($staff)->get(route('admin.dashboard'))
            ->assertDontSee(route('admin.push-campaigns.index'), false);
        $this->assertSame(PushCampaign::DRAFT, $campaign->fresh()->status);
    }

    public function test_admin_creates_a_draft(): void
    {
        $this->actingAs($this->admin)->get(route('admin.push-campaigns.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee(route('admin.push-campaigns.index'), false);

        $this->actingAs($this->admin)
            ->post(route('admin.push-campaigns.store'), $this->fields(['url' => '/menu']))
            ->assertRedirect();

        $campaign = PushCampaign::sole();
        $this->assertSame(PushCampaign::DRAFT, $campaign->status);
        $this->assertSame($this->admin->id, $campaign->created_by);
        $this->assertSame('/menu', $campaign->url);
    }

    public function test_links_must_stay_on_this_site(): void
    {
        foreach (['https://evil.example', '//evil.example', '/\\evil.example', 'menu', '/menu page'] as $url) {
            $this->actingAs($this->admin)
                ->post(route('admin.push-campaigns.store'), $this->fields(['url' => $url]))
                ->assertSessionHasErrors('url');
        }

        $this->actingAs($this->admin)
            ->post(route('admin.push-campaigns.store'), $this->fields(['title_en' => '', 'body_ar' => str_repeat('a', 241)]))
            ->assertSessionHasErrors(['title_en', 'body_ar']);

        $this->assertSame(0, PushCampaign::count());
    }

    public function test_preview_counts_only_active_member_devices(): void
    {
        $this->seedAudience();

        $this->actingAs($this->admin)
            ->get(route('admin.push-campaigns.show', $this->draft()))
            ->assertOk()
            ->assertSee(__('campaigns.audience_text', ['members' => 2, 'devices' => 3]))
            ->assertSee('name="expected_devices" value="3"', false);
    }

    public function test_nothing_is_sent_without_explicit_confirmation(): void
    {
        Queue::fake();
        $this->seedAudience();
        $campaign = $this->draft();

        $this->actingAs($this->admin)
            ->post(route('admin.push-campaigns.send', $campaign), ['expected_devices' => 3])
            ->assertSessionHasErrors('confirm');

        $this->assertSame(PushCampaign::DRAFT, $campaign->fresh()->status);
        Queue::assertNothingPushed();
    }

    public function test_confirmed_send_queues_the_fan_out_once_on_the_database_queue(): void
    {
        Queue::fake();
        $this->seedAudience();
        $campaign = $this->draft();

        $this->send($campaign, 3)->assertRedirect(route('admin.push-campaigns.index'))->assertSessionHas('success');
        $this->send($campaign, 3)->assertSessionHas('error', __('campaigns.messages.already_sent'));

        Queue::assertPushed(SendPushCampaign::class, 1);
        Queue::assertPushed(SendPushCampaign::class, fn (SendPushCampaign $job) => $job->campaignId === $campaign->id
            && $job->connection === 'database');

        $campaign->refresh();
        $this->assertSame(PushCampaign::QUEUED, $campaign->status);
        $this->assertSame($this->admin->id, $campaign->sent_by);
    }

    public function test_send_is_refused_when_the_audience_changed_or_push_is_not_configured(): void
    {
        Queue::fake();
        $campaign = $this->draft();

        $this->send($campaign, 0)->assertSessionHas('error', __('campaigns.messages.no_recipients'));

        $this->seedAudience();
        $this->send($campaign, 2)->assertSessionHas('error', __('campaigns.messages.audience_changed'));

        config(['services.webpush.vapid.private_key' => null]);
        $this->send($campaign, 3)->assertSessionHas('error', __('campaigns.messages.not_configured'));

        $this->assertSame(PushCampaign::DRAFT, $campaign->fresh()->status);
        Queue::assertNothingPushed();
    }

    public function test_fan_out_delivers_once_per_device_in_its_language_and_matches_the_preview(): void
    {
        Queue::fake();
        $this->seedAudience();
        $campaign = $this->draft(['url' => '/menu']);
        $this->send($campaign, 3);

        (new SendPushCampaign($campaign->id))->handle();
        (new SendPushCampaign($campaign->id))->handle();

        Queue::assertPushed(SendPushNotification::class, 3);
        Queue::assertPushed(SendPushNotification::class, fn (SendPushNotification $job) => $job->connection === 'database'
            && $job->payload['tag'] === "campaign-{$campaign->id}"
            && $job->payload['url'] === '/menu');
        Queue::assertPushed(SendPushNotification::class, fn (SendPushNotification $job) => $job->payload === $campaign->messageFor('ar')->toArray());
        Queue::assertPushed(SendPushNotification::class, fn (SendPushNotification $job) => $job->payload === $campaign->messageFor('en')->toArray());

        $campaign->refresh();
        $this->assertSame(PushCampaign::SENT, $campaign->status);
        $this->assertSame(3, $campaign->recipients_count);
        $this->assertNotNull($campaign->sent_at);
    }

    public function test_drafts_are_never_fanned_out_and_failures_are_marked(): void
    {
        Queue::fake();
        $this->seedAudience();
        $draft = $this->draft();

        (new SendPushCampaign($draft->id))->handle();
        Queue::assertNotPushed(SendPushNotification::class);
        $this->assertSame(PushCampaign::DRAFT, $draft->fresh()->status);

        $this->send($draft, 3);
        (new SendPushCampaign($draft->id))->failed(null);
        $this->assertSame(PushCampaign::FAILED, $draft->fresh()->status);
    }

    public function test_only_drafts_can_be_deleted(): void
    {
        Queue::fake();
        $this->seedAudience();
        $draft = $this->draft();
        $sent = $this->draft();
        $this->send($sent, 3);

        $this->actingAs($this->admin)->delete(route('admin.push-campaigns.destroy', $draft))->assertSessionHas('success');
        $this->actingAs($this->admin)->delete(route('admin.push-campaigns.destroy', $sent))->assertSessionHas('error');

        $this->assertNull($draft->fresh());
        $this->assertNotNull($sent->fresh());
    }

    public function test_index_lists_campaigns(): void
    {
        $this->draft(['title_en' => 'Weekend offer', 'title_ar' => 'عرض نهاية الأسبوع']);

        $this->actingAs($this->admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.push-campaigns.index'))
            ->assertOk()
            ->assertSee('Weekend offer');
    }

    private function send(PushCampaign $campaign, int $expected)
    {
        return $this->actingAs($this->admin)->post(route('admin.push-campaigns.send', $campaign), [
            'confirm' => '1',
            'expected_devices' => $expected,
        ]);
    }

    /** Two active members with three devices, plus devices that must never be counted. */
    private function seedAudience(): void
    {
        $first = $this->makeUser();
        $second = $this->makeUser();
        $this->subscribe($first, 'a', 'ar');
        $this->subscribe($first, 'b', 'en');
        $this->subscribe($second, 'c', null);
        $this->subscribe($this->makeUser(['is_active' => false]), 'inactive', 'ar');
        $this->subscribe($this->makeUser(['role' => 'staff']), 'staff', 'en');
    }

    private function subscribe(User $user, string $suffix, ?string $locale): void
    {
        $subscription = new PushSubscription([
            'endpoint' => "https://fcm.googleapis.com/fcm/send/{$suffix}",
            'public_key' => 'p256dh-key',
            'auth_token' => 'auth-secret',
            'locale' => $locale,
        ]);
        $subscription->user_id = $user->id;
        $subscription->save();
    }

    private function draft(array $overrides = []): PushCampaign
    {
        $campaign = new PushCampaign($this->fields($overrides));
        $campaign->status = PushCampaign::DRAFT;
        $campaign->created_by = $this->admin->id;
        $campaign->save();

        return $campaign->fresh();
    }

    private function fields(array $overrides = []): array
    {
        return array_merge([
            'title_ar' => 'عرض خاص',
            'title_en' => 'Special offer',
            'body_ar' => 'خصم على القهوة اليوم',
            'body_en' => 'Coffee discount today',
            'url' => null,
        ], $overrides);
    }
}
