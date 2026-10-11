<?php

namespace Tests\Feature\Push;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\AuditTestCase;

class PushSubscriptionTest extends AuditTestCase
{
    private const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/example-token';

    public function test_endpoint_hash_is_derived_from_the_endpoint(): void
    {
        $subscription = $this->subscribe($this->makeUser());

        $this->assertSame(hash('sha256', self::ENDPOINT), $subscription->endpoint_hash);
        $this->assertSame(PushSubscription::hashEndpoint(self::ENDPOINT), $subscription->endpoint_hash);
    }

    public function test_browser_keys_are_encrypted_at_rest_and_hidden_from_serialization(): void
    {
        $subscription = $this->subscribe($this->makeUser());
        $raw = DB::table('push_subscriptions')->where('id', $subscription->id)->first();

        $this->assertNotSame('p256dh-key', $raw->public_key);
        $this->assertNotSame('auth-secret', $raw->auth_token);
        $this->assertSame('p256dh-key', Crypt::decryptString($raw->public_key));
        $this->assertSame('auth-secret', Crypt::decryptString($raw->auth_token));

        $fresh = $subscription->fresh();
        $this->assertSame('p256dh-key', $fresh->public_key);
        $this->assertSame('auth-secret', $fresh->auth_token);
        $this->assertArrayNotHasKey('public_key', $fresh->toArray());
        $this->assertArrayNotHasKey('auth_token', $fresh->toArray());
    }

    public function test_the_same_endpoint_cannot_be_stored_twice_even_for_another_user(): void
    {
        $this->subscribe($this->makeUser());

        $this->expectException(UniqueConstraintViolationException::class);
        $this->subscribe($this->makeUser());
    }

    public function test_owner_is_not_mass_assignable(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();

        $subscription = new PushSubscription;
        $subscription->fill(['user_id' => $other->id, 'endpoint' => self::ENDPOINT]);

        $this->assertNull($subscription->user_id);
        $this->assertSame(0, $owner->pushSubscriptions()->count());
    }

    public function test_deleting_a_user_deletes_their_subscriptions_only(): void
    {
        $member = $this->makeUser();
        $other = $this->makeUser();
        $this->subscribe($member);
        $this->subscribe($other, self::ENDPOINT.'-other');

        $member->delete();

        $this->assertSame(0, PushSubscription::query()->where('user_id', $member->id)->count());
        $this->assertSame(1, $other->pushSubscriptions()->count());
    }

    public function test_migration_rolls_back_and_reapplies_cleanly(): void
    {
        $migration = require database_path('migrations/2026_10_11_000000_create_push_subscriptions_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasTable('push_subscriptions'));

        $migration->up();
        $this->assertTrue(Schema::hasTable('push_subscriptions'));
    }

    private function subscribe(User $user, string $endpoint = self::ENDPOINT): PushSubscription
    {
        $subscription = new PushSubscription([
            'endpoint' => $endpoint,
            'public_key' => 'p256dh-key',
            'auth_token' => 'auth-secret',
            'user_agent' => 'PHPUnit',
        ]);
        $subscription->user_id = $user->id;
        $subscription->save();

        return $subscription;
    }
}
