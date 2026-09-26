<?php

namespace Tests\Feature\Admin;

use App\Sales\MemberQrToken;
use Tests\AuditTestCase;

class MemberQrCheckoutTest extends AuditTestCase
{
    public function test_token_resolves_only_valid_unexpired_active_members(): void
    {
        $tokens = app(MemberQrToken::class);
        $member = $this->makeUser(['role' => 'member']);
        $token = $tokens->issue($member);

        $this->assertTrue($tokens->resolve($token)->is($member));
        $arabicDigits = array_combine(range(0, 9), ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩']);
        $this->assertTrue($tokens->resolve(strtr($token, $arabicDigits))->is($member));

        $tampered = substr($token, 0, 25).($member->id + 1);
        $this->assertNull($tokens->resolve($tampered));
        $this->assertNull($tokens->resolve('FNG-'.$member->member_card_number));

        $this->travel(MemberQrToken::TTL_SECONDS + 1)->seconds();
        $this->assertNull($tokens->resolve($token));
    }

    public function test_token_is_rejected_for_inactive_members_and_staff(): void
    {
        $tokens = app(MemberQrToken::class);
        $inactive = $this->makeUser(['role' => 'member', 'is_active' => false]);
        $staff = $this->makeUser(['role' => 'staff']);

        $this->assertNull($tokens->resolve($tokens->issue($inactive)));
        $this->assertNull($tokens->resolve($tokens->issue($staff)));
    }

    public function test_only_members_can_fetch_their_uncached_qr(): void
    {
        $member = $this->makeUser(['role' => 'member']);
        $staff = $this->makeUser(['role' => 'staff']);

        $this->get(route('member.qr'))->assertRedirect(route('login'));
        $this->actingAs($staff)->get(route('member.qr'))->assertForbidden();

        $response = $this->actingAs($member)->get(route('member.qr'))->assertOk();
        $this->assertSame('image/svg+xml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_cashier_scan_identifies_member_and_sale_awards_points_per_item(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $member = $this->makeUser(['role' => 'member', 'points_balance' => 10]);
        $token = app(MemberQrToken::class)->issue($member);

        $this->actingAs($member)->postJson(route('admin.checkout.scan'), ['token' => $token])->assertForbidden();
        $this->actingAs($staff)->postJson(route('admin.checkout.scan'), ['token' => '123'])->assertUnprocessable();

        $this->actingAs($staff)->postJson(route('admin.checkout.scan'), ['token' => $token])
            ->assertOk()
            ->assertExactJson(['id' => $member->id, 'name' => $member->name, 'points_balance' => 10]);

        $product = $this->makeProduct(20000);
        $this->actingAs($staff)->post(route('admin.checkout.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
            'discount_amount' => 0,
            'cash_received' => 60000,
            'customer_id' => $member->id,
        ])->assertRedirect(route('admin.checkout.index'));

        $this->assertSame(13, $member->fresh()->points_balance);
    }
}
