<?php

namespace Tests\Feature\Shop;

use App\Enums\FulfillmentType;
use App\Models\Product;
use App\Shop\CartPricer;
use App\Shop\CartService;
use App\Shop\OrderWorkflow;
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

    /** The default test store keeps live objects; production stores serialize them. */
    public function test_public_pages_still_work_when_the_catalog_comes_back_from_a_serializing_store(): void
    {
        config(['cache.stores.array.serialize' => true]);
        Cache::forgetDriver('array');

        $product = $this->makeProduct(attrs: ['name_en' => 'Latte']);
        $product->update(['is_featured' => true]);
        $product->category->update(['is_active' => false]); // hidden as a tab, still named on its product

        $fresh = Product::catalog();
        $cached = Product::catalog();

        $this->assertEquals($fresh, $cached);
        $this->assertCount(0, $cached['categories']);
        $this->assertTrue($cached['products']->sole()->is($product));
        $this->assertTrue($cached['products']->sole()->relationLoaded('category'));
        $this->assertTrue($cached['products']->sole()->category->is($product->category));

        $this->get(route('home'))->assertOk()->assertSee('Latte');
        $this->get(route('menu'))->assertOk()->assertSee('Latte');
    }

    public function test_an_order_that_uses_up_the_stock_shows_sold_out_on_the_menu_right_away(): void
    {
        $product = $this->makeProduct(attrs: ['name_en' => 'Kunafa']);
        $product->update(['stock_quantity' => 1]);
        $this->get(route('menu'))->assertDontSee(__('shop.menu.sold_out')); // warms the cache

        $this->placeOrder($this->makeUser(), $product);

        $this->assertSame(0, $product->fresh()->stock_quantity);
        $this->get(route('menu'))->assertSee(__('shop.menu.sold_out'));
    }

    public function test_cancelling_an_order_puts_its_stock_back_on_the_menu_right_away(): void
    {
        $product = $this->makeProduct(attrs: ['name_en' => 'Kunafa']);
        $product->update(['stock_quantity' => 1]);
        $order = $this->placeOrder($this->makeUser(), $product);
        $this->get(route('menu'))->assertSee(__('shop.menu.sold_out')); // warms the cache

        app(OrderWorkflow::class)->cancel($order, $this->makeUser(['role' => 'staff']));

        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->get(route('menu'))->assertDontSee(__('shop.menu.sold_out'));
    }

    public function test_the_catalog_cache_clears_only_once_the_stock_change_commits(): void
    {
        $product = $this->makeProduct();
        $product->update(['stock_quantity' => 2]);
        Product::catalog(); // warms the cache

        DB::transaction(function () use ($product): void {
            $product->decrement('stock_quantity');
            // A request reading now would still see the old stock, so the cache must survive until commit.
            $this->assertTrue(Cache::has(Product::CATALOG_CACHE_KEY));
        });

        $this->assertFalse(Cache::has(Product::CATALOG_CACHE_KEY));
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
