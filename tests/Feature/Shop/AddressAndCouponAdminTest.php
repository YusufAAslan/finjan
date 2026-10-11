<?php

namespace Tests\Feature\Shop;

use App\Models\Address;
use App\Models\Coupon;

class AddressAndCouponAdminTest extends ShopTestCase
{
    private function addressInput(array $over = []): array
    {
        return array_merge([
            'label' => 'Work',
            'recipient_name' => 'Sam',
            'phone' => '+963 911 222 333',
            'city' => 'Damascus',
            'street' => 'Main St',
        ], $over);
    }

    public function test_first_address_becomes_default_and_default_is_unique(): void
    {
        $member = $this->makeUser();

        $this->actingAs($member)->post(route('member.addresses.store'), $this->addressInput())->assertSessionHasNoErrors();
        $first = Address::query()->firstOrFail();
        $this->assertTrue($first->is_default);

        $this->actingAs($member)->post(route('member.addresses.store'), $this->addressInput(['label' => 'Home']));
        $this->assertTrue($first->fresh()->is_default);

        $this->actingAs($member)->post(route('member.addresses.store'), $this->addressInput(['label' => 'Gym', 'is_default' => 1]));
        $this->assertSame(1, Address::query()->where('user_id', $member->id)->where('is_default', true)->count());
        $this->assertSame('Gym', Address::query()->where('is_default', true)->value('label'));
    }

    public function test_deleting_the_default_promotes_another(): void
    {
        $member = $this->makeUser();
        $a = $this->makeAddress($member, ['label' => 'A', 'is_default' => true]);
        $b = $this->makeAddress($member, ['label' => 'B']);

        $this->actingAs($member)->delete(route('member.addresses.destroy', $a->id));

        $this->assertTrue($b->fresh()->is_default);
    }

    public function test_addresses_are_private_to_their_owner(): void
    {
        $owner = $this->makeUser(['email' => 'o@example.com']);
        $stranger = $this->makeUser(['email' => 's@example.com']);
        $address = $this->makeAddress($owner);

        $this->actingAs($stranger)->get(route('member.addresses.edit', $address->id))->assertNotFound();
        $this->actingAs($stranger)->put(route('member.addresses.update', $address->id), $this->addressInput(['city' => 'Hacked']))->assertNotFound();
        $this->actingAs($stranger)->delete(route('member.addresses.destroy', $address->id))->assertNotFound();

        $this->assertSame('Damascus', $address->fresh()->city);
    }

    public function test_address_validation_and_cap(): void
    {
        $member = $this->makeUser();

        $this->actingAs($member)->post(route('member.addresses.store'), $this->addressInput(['phone' => 'abc']))
            ->assertSessionHasErrors('phone');
        $this->actingAs($member)->post(route('member.addresses.store'), $this->addressInput(['street' => '']))
            ->assertSessionHasErrors('street');

        config(['business.shop.max_addresses' => 1]);
        $this->makeAddress($member);
        $this->actingAs($member)->post(route('member.addresses.store'), $this->addressInput())->assertSessionHasErrors('label');
        $this->assertSame(1, Address::query()->count());
    }

    public function test_admin_manages_coupons_and_staff_cannot(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'email' => 'ad@example.com']);
        $staff = $this->makeUser(['role' => 'staff', 'email' => 'st@example.com']);

        $this->actingAs($staff)->get(route('admin.coupons.index'))->assertStatus(403);

        $this->actingAs($admin)->post(route('admin.coupons.store'), [
            'code' => 'summer-25', 'type' => 'percent', 'value' => 15, 'max_discount' => 10000, 'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $coupon = Coupon::query()->firstOrFail();
        $this->assertSame('SUMMER-25', $coupon->code);

        $this->actingAs($admin)->get(route('admin.coupons.index'))->assertOk()->assertSee('SUMMER-25');
        $this->actingAs($admin)->put(route('admin.coupons.update', $coupon), [
            'code' => 'SUMMER-25', 'type' => 'fixed', 'value' => 3000,
        ])->assertSessionHasNoErrors();

        $coupon->refresh();
        $this->assertNull($coupon->max_discount);
        $this->assertFalse($coupon->is_active);
    }

    public function test_coupon_validation(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $this->makeCoupon(['code' => 'DUP']);

        $this->actingAs($admin)->post(route('admin.coupons.store'), ['code' => 'dup', 'type' => 'percent', 'value' => 5])
            ->assertSessionHasErrors('code');
        $this->actingAs($admin)->post(route('admin.coupons.store'), ['code' => 'BIG', 'type' => 'percent', 'value' => 150])
            ->assertSessionHasErrors('value');
        $this->actingAs($admin)->post(route('admin.coupons.store'), [
            'code' => 'BAD', 'type' => 'fixed', 'value' => 10, 'starts_at' => '2030-01-02', 'expires_at' => '2030-01-01',
        ])->assertSessionHasErrors('expires_at');
    }

    public function test_used_coupon_cannot_be_deleted_but_unused_can(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $member = $this->makeUser(['email' => 'm@example.com']);
        $used = $this->makeCoupon(['code' => 'USED']);
        $unused = $this->makeCoupon(['code' => 'UNUSED']);

        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $this->makeProduct(50000)->id]);
        $this->actingAs($member)->post(route('cart.coupon.apply'), ['code' => 'USED']);
        $this->actingAs($member)->post(route('checkout.place'), ['fulfillment_type' => 'pickup']);

        $this->actingAs($admin)->delete(route('admin.coupons.destroy', $used))->assertSessionHas('error');
        $this->assertNotNull($used->fresh());

        $this->actingAs($admin)->delete(route('admin.coupons.destroy', $unused))->assertSessionHasNoErrors();
        $this->assertNull(Coupon::query()->where('code', 'UNUSED')->first());
    }

    public function test_expired_and_inactive_coupons_are_refused(): void
    {
        $member = $this->makeUser();
        $this->makeCoupon(['code' => 'OLD', 'expires_at' => now()->subDay()]);
        $this->makeCoupon(['code' => 'OFF', 'is_active' => false]);
        $this->makeCoupon(['code' => 'BIGONLY', 'min_subtotal' => 500000]);
        $this->makeCoupon(['code' => 'SOON', 'starts_at' => now()->addDay()]);
        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $this->makeProduct(10000)->id]);

        foreach (['OLD', 'OFF', 'BIGONLY', 'SOON'] as $code) {
            $this->actingAs($member)->post(route('cart.coupon.apply'), ['code' => $code])->assertSessionHasErrors('code');
        }
    }
}
