<?php

namespace Tests\Feature\Audit;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\AuditTestCase;

class EmailVerificationAndPasswordResetTest extends AuditTestCase
{
    public function test_registration_sends_verification_and_blocks_member_area_until_verified(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Sara', 'email' => 'sara@example.com', 'phone' => '+963912345678',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'sara@example.com')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->actingAs($user)->get(route('member.dashboard'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk()->assertSee('sara@example.com');

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
        $this->get($url)->assertRedirect(route('member.dashboard'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get(route('member.dashboard'))->assertOk();
    }

    public function test_verification_link_rejects_tampering_and_other_users(): void
    {
        $member = $this->makeUser(['email_verified_at' => null]);
        $other = $this->makeUser(['email_verified_at' => null]);

        $this->actingAs($member)
            ->get(route('verification.verify', ['id' => $member->id, 'hash' => sha1($member->email)]))
            ->assertForbidden();

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $other->id, 'hash' => sha1($other->email),
        ]);
        $this->actingAs($member)->get($url)->assertForbidden();
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }

    public function test_changing_profile_email_requires_reverification(): void
    {
        Notification::fake();
        $member = $this->makeUser();

        $this->actingAs($member)->put(route('member.profile.update'), [
            'name' => 'Test User', 'email' => 'new@example.com', 'phone' => '+963912345678',
        ]);

        $this->assertFalse($member->fresh()->hasVerifiedEmail());
        Notification::assertSentTo($member, VerifyEmail::class);
    }

    public function test_password_reset_flow_without_account_enumeration(): void
    {
        Notification::fake();
        $member = $this->makeUser(['email' => 'reset@example.com']);

        $this->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHas('status', __('passwords.sent'));
        $this->post(route('password.email'), ['email' => 'reset@example.com'])
            ->assertSessionHas('status', __('passwords.sent'));

        $token = null;
        Notification::assertSentTo($member, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => 'reset@example.com']))->assertOk();

        $this->post(route('password.update'), [
            'token' => 'wrong', 'email' => 'reset@example.com',
            'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertSessionHasErrors('email');

        $this->post(route('password.update'), [
            'token' => $token, 'email' => 'reset@example.com',
            'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('newpassword1', $member->fresh()->password));
    }

    public function test_auth_pages_render_password_toggle_and_forgot_link(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('data-password-toggle', false);
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'), false);
        $this->get(route('password.request'))->assertOk();
    }
}
