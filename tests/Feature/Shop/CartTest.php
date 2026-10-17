<?php

namespace Tests\Feature\Shop;

use App\Models\Cart;

class CartTest extends ShopTestCase
{
    public function test_guest_can_add_to_cart_and_see_it(): void
    {
        $product = $this->makeProduct(30000);

        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertOk()
            ->assertJson(['count' => 2]);

        $this->get(route('cart.show'))->assertOk()->assertSee('Test Coffee')->assertSee('60,000');
    }

    public function test_adding_the_same_product_increases_quantity(): void
    {
        $product = $this->makeProduct();

        $this->post(route('cart.add'), ['product_id' => $product->id]);
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2]);

        $this->assertSame(3, Cart::query()->firstOrFail()->items()->sum('quantity'));
        $this->assertSame(1, Cart::query()->firstOrFail()->items()->count());
    }

    public function test_inactive_product_cannot_be_added(): void
    {
        $product = $this->makeProduct(attrs: ['is_active' => false]);

        $this->postJson(route('cart.add'), ['product_id' => $product->id])->assertStatus(422);
        $this->assertSame(0, Cart::query()->count());
    }

    public function test_sold_out_and_over_stock_are_refused(): void
    {
        $product = $this->makeProduct();
        $product->update(['stock_quantity' => 2]);

        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 3])->assertStatus(422);
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertStatus(422);

        $product->update(['stock_quantity' => 0]);
        $this->postJson(route('cart.add'), ['product_id' => $product->id])->assertStatus(422);
    }

    public function test_quantity_is_capped(): void
    {
        $product = $this->makeProduct();
        $max = (int) config('business.shop.max_item_quantity');

        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => $max + 1])->assertStatus(422);
    }

    public function test_update_and_remove(): void
    {
        $product = $this->makeProduct();
        $this->post(route('cart.add'), ['product_id' => $product->id]);

        $this->patch(route('cart.update', $product), ['quantity' => 4])->assertRedirect(route('cart.show'));
        $this->assertSame(4, (int) Cart::query()->firstOrFail()->items()->value('quantity'));

        $this->patch(route('cart.update', $product), ['quantity' => 0]);
        $this->assertSame(0, Cart::query()->firstOrFail()->items()->count());
    }

    public function test_guest_cart_merges_into_member_cart_on_login(): void
    {
        $member = $this->makeUser(['email' => 'm@example.com', 'password' => 'secret-pass-1']);
        $product = $this->makeProduct();

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2]);

        $this->post(route('login'), ['email' => 'm@example.com', 'password' => 'secret-pass-1'])
            ->assertSessionHasNoErrors();

        $cart = Cart::query()->where('user_id', $member->id)->firstOrFail();
        $this->assertSame(2, (int) $cart->items()->sum('quantity'));
        $this->assertNull($cart->token);
    }

    public function test_one_member_never_sees_another_members_cart(): void
    {
        $alice = $this->makeUser(['email' => 'a@example.com']);
        $bob = $this->makeUser(['email' => 'b@example.com']);
        $product = $this->makeProduct(attrs: ['name_en' => 'Alice Latte']);

        $this->actingAs($alice)->post(route('cart.add'), ['product_id' => $product->id]);

        $this->actingAs($bob)->get(route('cart.show'))->assertOk()->assertSee(__('shop.cart.empty'));
        $this->assertSame(0, (int) Cart::query()->where('user_id', $bob->id)->withCount('items')->first()?->items_count);
    }

    public function test_cart_coupon_apply_and_remove(): void
    {
        $member = $this->makeUser();
        $this->makeCoupon();
        $product = $this->makeProduct(50000);

        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $product->id]);
        $this->actingAs($member)->post(route('cart.coupon.apply'), ['code' => ' save10 '])->assertSessionHasNoErrors();
        $this->actingAs($member)->get(route('cart.show'))->assertSee('SAVE10')->assertSee('45,000');

        $this->actingAs($member)->delete(route('cart.coupon.remove'));
        $this->actingAs($member)->get(route('cart.show'))->assertDontSee('SAVE10');
    }

    public function test_invalid_coupon_is_rejected(): void
    {
        $member = $this->makeUser();
        $product = $this->makeProduct();
        $this->actingAs($member)->post(route('cart.add'), ['product_id' => $product->id]);

        $this->actingAs($member)->post(route('cart.coupon.apply'), ['code' => 'NOPE'])
            ->assertSessionHasErrors('code');
    }
}
