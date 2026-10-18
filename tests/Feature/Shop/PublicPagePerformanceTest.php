<?php

namespace Tests\Feature\Shop;

use App\Enums\FulfillmentType;
use App\Models\Product;
use App\Shop\CartPricer;
use App\Shop\CartService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PublicPagePerformanceTest extends ShopTestCase
{
    // ─── Cart badge kept in the session ───────────────────────────────────────

    public function test_badge_count_is_stored_in_the_session_and_costs_no_cart_queries_afterwards(): void
    {
        $product = $this->makeProduct();
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();

        $this->get(route('menu'))->assertOk()->assertSessionHas(CartService::COUNT_KEY, 2);

        DB::enableQueryLog();
        $this->get(route('menu'))->assertOk();
        $cartQueries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'cart'));

        $this->assertCount(0, $cartQueries);
    }

    public function test_every_cart_change_refreshes_the_badge(): void
    {
        $product = $this->makeProduct();

        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])->assertJson(['count' => 2]);
        $this->patch(route('cart.update', $product), ['quantity' => 5]);
        $this->get(route('menu'))->assertSessionHas(CartService::COUNT_KEY, 5);

        $this->delete(route('cart.remove', $product));
        $this->get(route('menu'))->assertSessionHas(CartService::COUNT_KEY, 0);
    }

    public function test_signing_in_swaps_the_badge_to_the_members_cart(): void
    {
        $member = $this->makeUser();
        $product = $this->makeProduct();
        $this->actingAs($member)->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 3]);
        auth()->logout();
        $this->flushSession();

        $this->get(route('menu'))->assertSessionHas(CartService::COUNT_KEY, 0);
        $this->post(route('login'), ['email' => $member->email, 'password' => 'password123']);

        $this->get(route('menu'))->assertSessionHas(CartService::COUNT_KEY, 3);
    }

    public function test_placing_an_order_empties_the_badge(): void
    {
        $member = $this->makeUser();
        $this->placeOrder($member, $this->makeProduct());

        $this->get(route('menu'))->assertSessionHas(CartService::COUNT_KEY, 0);
    }

    // ─── Cached catalog + static placeholders ─────────────────────────────────

    public function test_catalog_is_cached_but_cleared_when_a_product_changes(): void
    {
        $product = $this->makeProduct(attrs: ['name_en' => 'Latte']);
        $this->get(route('menu'))->assertSee('Latte');

        // A change that bypasses model events stays hidden until the 60 s cache expires.
        DB::table('products')->whereKey($product->id)->update(['name_en' => 'Hidden']);
        $this->get(route('menu'))->assertSee('Latte')->assertDontSee('Hidden');

        // Saving through the model clears the cache.
        $product->update(['name_en' => 'Mocha']);
        $this->get(route('menu'))->assertSee('Mocha')->assertDontSee('Latte');
        $this->assertTrue(Cache::has(Product::CATALOG_CACHE_KEY));
    }

    public function test_home_shows_only_featured_products_from_the_cached_catalog(): void
    {
        $featured = $this->makeProduct(attrs: ['name_en' => 'Star Item']);
        $featured->update(['is_featured' => true]);
        $this->makeProduct(attrs: ['name_en' => 'Plain Item']);

        $this->get(route('home'))->assertSee('Star Item')->assertDontSee('Plain Item');
    }

    public function test_placeholder_artwork_is_a_static_file_chosen_by_category_and_name(): void
    {
        $cold = $this->makeProduct(attrs: ['category' => ['slug' => 'cold-drinks']]);
        $sweet = $this->makeProduct(attrs: ['name_en' => 'Maamoul box']);
        $dallah = $this->makeProduct(attrs: ['name_ar' => 'قهوة عربية']);
        $default = $this->makeProduct();

        $this->assertSame('cold', $cold->placeholder_type);
        $this->assertSame('sweet', $sweet->placeholder_type);
        $this->assertSame('dallah', $dallah->placeholder_type);
        $this->assertSame('espresso', $default->placeholder_type);
        $this->assertStringEndsWith('images/placeholders/cold.svg', $cold->image_url);

        foreach (['dallah', 'cold', 'sweet', 'espresso'] as $type) {
            $this->assertFileExists(public_path("images/placeholders/{$type}.svg"));
        }

        $page = $this->get(route('menu'))->assertOk();
        $page->assertSee('images/placeholders/cold.svg', false)->assertDontSee('<svg class="product-placeholder"', false);
    }

    // ─── Checkout pricing ─────────────────────────────────────────────────────

    public function test_delivery_summary_derived_from_pickup_matches_a_full_recalculation(): void
    {
        $member = $this->makeUser();
        $this->actingAs($member)->postJson(route('cart.add'), ['product_id' => $this->makeProduct(30000)->id, 'quantity' => 2]);
        $cart = app(CartService::class)->current();
        $pricer = app(CartPricer::class);

        $pickup = $pricer->summarize($cart, $member, FulfillmentType::Pickup);

        $this->assertEquals(
            $pricer->summarize($cart, $member, FulfillmentType::Delivery),
            $pricer->withFulfillment($pickup, FulfillmentType::Delivery),
        );
        $this->assertSame(65000.0, $pricer->withFulfillment($pickup, FulfillmentType::Delivery)->total);
    }
}
