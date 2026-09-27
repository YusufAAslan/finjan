<?php

namespace Tests\Feature\Audit;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\AuditTestCase;

class AuthFunctionalAndSecurityTest extends AuditTestCase
{
    public function test_register_happy_path_creates_member_with_card(): void
    {
        $response = $this->post('/register', [
            'name'                  => 'أحمد علي',
            'email'                 => 'newmember@example.com',
            'phone'                 => '+963912345678',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticated();

        $user = User::where('email', 'newmember@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('member', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->member_card_number);
        $this->assertStringStartsWith('FNG-', $user->member_card_number);
    }

    public function test_register_rejects_empty_and_invalid_inputs(): void
    {
        $this->post('/register', [])->assertSessionHasErrors(['name', 'email', 'phone', 'password']);

        $this->post('/register', [
            'name'                  => '<script>alert(1)</script>',
            'email'                 => 'not-an-email',
            'phone'                 => 'abc',
            'password'              => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['name', 'email', 'phone', 'password']);

        $this->post('/register', [
            'name'                  => str_repeat('A', 300),
            'email'                 => 'ok@example.com',
            'phone'                 => '+963912345678',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors(['name']);

        $this->post('/register', [
            'name'                  => 'User 😀 Emoji',
            'email'                 => 'emoji@example.com',
            'phone'                 => '+963912345678',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors(['name']);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        $this->makeUser(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name'                  => 'Duplicate',
            'email'                 => 'taken@example.com',
            'phone'                 => '+963912345678',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors(['email']);
    }

    public function test_login_happy_path_and_role_redirects(): void
    {
        $admin = $this->makeUser(['email' => 'admin@test.com', 'role' => 'admin', 'password' => 'password123']);
        $staff = $this->makeUser(['email' => 'staff@test.com', 'role' => 'staff', 'password' => 'password123']);
        $member = $this->makeUser(['email' => 'member@test.com', 'role' => 'member', 'password' => 'password123']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post('/logout');

        $this->post('/login', ['email' => $staff->email, 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post('/logout');

        $this->post('/login', ['email' => $member->email, 'password' => 'password123'])
            ->assertRedirect(route('member.dashboard'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->makeUser([
            'email'     => 'inactive@test.com',
            'password'  => 'password123',
            'is_active' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email'    => 'inactive@test.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        // Same generic failure as bad credentials — no account enumeration
        $errors = session('errors')->get('email');
        $this->assertTrue(
            collect($errors)->contains(fn ($m) => str_contains(strtolower($m), 'incorrect')
                || str_contains(strtolower($m), 'credential')
                || str_contains($m, 'بيانات')
                || str_contains($m, 'غير صحيحة')),
            'Expected generic auth failure, got: '.json_encode($errors)
        );
        $this->assertFalse(
            collect($errors)->contains(fn ($m) => str_contains(strtolower($m), 'deactivat')
                || str_contains($m, 'تعطيل')),
            'Inactive login must not reveal deactivation status'
        );
    }

    public function test_deactivated_user_session_is_terminated(): void
    {
        $user = $this->makeUser([
            'email'    => 'active-then-not@test.com',
            'password' => 'password123',
            'role'     => 'member',
        ]);

        $this->actingAs($user);

        $user->is_active = false;
        $user->save();

        $this->get(route('member.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_bad_credentials_do_not_authenticate(): void
    {
        $this->makeUser(['email' => 'real@test.com', 'password' => 'password123']);

        $this->from('/login')->post('/login', [
            'email'    => 'real@test.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_rate_limiter_trips_after_five_failures(): void
    {
        $this->makeUser(['email' => 'rate@test.com', 'password' => 'password123']);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email'    => 'rate@test.com',
                'password' => 'wrong',
            ]);
        }

        $response = $this->from('/login')->post('/login', [
            'email'    => 'rate@test.com',
            'password' => 'wrong',
        ]);

        // Route middleware throttle:5,1 returns 429; LoginRequest RateLimiter uses session errors.
        if ($response->status() === 429) {
            $response->assertStatus(429);
            return;
        }

        $response->assertSessionHasErrors('email');
        $message = session('errors')->first('email');
        $this->assertTrue(
            str_contains(strtolower($message), 'second')
            || str_contains($message, 'ثانية')
            || str_contains(strtolower($message), 'wait')
            || str_contains(strtolower($message), 'too many'),
            "Expected throttle message, got: {$message}"
        );
    }

    public function test_register_mass_assignment_cannot_escalate_role(): void
    {
        $this->post('/register', [
            'name'                  => 'Hacker',
            'email'                 => 'hacker@example.com',
            'phone'                 => '+963912345678',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role'                  => 'admin',
            'points_balance'        => 99999,
            'is_active'             => 0,
            'member_card_number'    => 'FNG-HACKED01',
            'email_verified_at'     => now()->toDateTimeString(),
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'hacker@example.com')->first();
        $this->assertSame('member', $user->role);
        $this->assertSame(0, (int) $user->points_balance);
        $this->assertTrue($user->is_active);
        $this->assertNotSame('FNG-HACKED01', $user->member_card_number);
        $this->assertNull($user->email_verified_at);
    }

    public function test_weak_password_rejected_on_register(): void
    {
        $this->post('/register', [
            'name'                  => 'Weak Pass',
            'email'                 => 'weak@example.com',
            'phone'                 => '+963912345678',
            'password'              => '123',
            'password_confirmation' => '123',
        ])->assertSessionHasErrors('password');
    }

    public function test_password_is_hashed_not_stored_plaintext(): void
    {
        $this->post('/register', [
            'name'                  => 'Hash Check',
            'email'                 => 'hash@example.com',
            'phone'                 => '+963912345678',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $hash = User::where('email', 'hash@example.com')->value('password');
        $this->assertNotSame('password123', $hash);
        $this->assertTrue(Hash::check('password123', $hash));
    }

    public function test_remember_me_sets_remember_token(): void
    {
        $user = $this->makeUser(['email' => 'remember@test.com', 'password' => 'password123']);

        $this->post('/login', [
            'email'    => $user->email,
            'password' => 'password123',
            'remember' => '1',
        ])->assertRedirect();

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_logout_invalidates_session(): void
    {
        $user = $this->makeUser(['role' => 'member']);
        $this->actingAs($user)->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
