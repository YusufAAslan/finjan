<?php

namespace Tests\Unit\AI;

use App\AI\MenuProductRetriever;
use App\Models\Product;
use Tests\AuditTestCase;

class MenuProductRetrieverTest extends AuditTestCase
{
    public function test_it_retrieves_relevant_products_from_english_arabic_and_turkish_queries(): void
    {
        $coffee = $this->makeProduct(25000, [
            'name_en' => 'Latte',
            'name_ar' => 'لاتيه',
            'category' => ['name_en' => 'Coffee', 'name_ar' => 'قهوة', 'slug' => 'coffee'],
        ]);
        $coffee->update([
            'description_en' => 'Strong double espresso with steamed milk.',
            'description_ar' => 'قهوة مزدوجة قوية مع حليب مبخر.',
        ]);
        $tea = $this->makeProduct(12000, [
            'name_en' => 'Black Tea',
            'name_ar' => 'شاي أسود',
            'category' => ['name_en' => 'Tea', 'name_ar' => 'شاي', 'slug' => 'tea'],
        ]);

        $retriever = app(MenuProductRetriever::class);

        foreach (['strong coffee with milk', 'قهوة قوية مع حليب', 'sütlü kahve'] as $question) {
            $products = $retriever->retrieve($question);

            $this->assertContains($coffee->id, $products->pluck('id')->all(), $question);
            $this->assertNotContains($tea->id, $products->pluck('id')->all(), $question);
        }
    }

    public function test_informal_turkish_tea_requests_retrieve_the_real_tea_product(): void
    {
        $tea = $this->makeProduct(12000, [
            'name_en' => 'Black Tea',
            'name_ar' => 'شاي أسود',
            'category' => ['name_en' => 'Tea', 'name_ar' => 'الشاي'],
        ]);
        $coffee = $this->makeProduct(25000, [
            'name_en' => 'Latte',
            'name_ar' => 'لاتيه',
            'category' => ['name_en' => 'Coffee', 'name_ar' => 'قهوة'],
        ]);

        $products = app(MenuProductRetriever::class)->retrieve('güzel bi cay öner');

        $this->assertSame([$tea->id], $products->pluck('id')->all());
        $this->assertNotContains($coffee->id, $products->pluck('id')->all());
    }

    public function test_it_ranks_the_cheapest_matching_product_first_and_honors_a_budget(): void
    {
        $category = $this->makeCategory([
            'name_en' => 'Coffee',
            'name_ar' => 'قهوة',
            'slug' => 'coffee',
        ]);
        $makeCoffee = fn (string $name, int $price): Product => Product::create([
            'category_id' => $category->id,
            'name_en' => $name,
            'name_ar' => $name,
            'price' => $price,
            'is_active' => true,
        ]);
        $expensive = $makeCoffee('Latte', 30000);
        $cheap = $makeCoffee('Espresso', 12000);
        $overBudget = $makeCoffee('Special Coffee', 50000);

        $products = app(MenuProductRetriever::class)->retrieve('cheapest coffee under 20,000 SYP');

        $this->assertSame([$cheap->id], $products->pluck('id')->all());
        $this->assertNotContains($expensive->id, $products->pluck('id')->all());
        $this->assertNotContains($overBudget->id, $products->pluck('id')->all());
    }

    public function test_a_cheapest_request_prioritizes_price_over_keyword_score(): void
    {
        $category = $this->makeCategory([
            'name_en' => 'Coffee',
            'name_ar' => 'قهوة',
            'slug' => 'coffee',
        ]);
        $makeCoffee = fn (string $name, int $price): Product => Product::create([
            'category_id' => $category->id,
            'name_en' => $name,
            'name_ar' => $name,
            'price' => $price,
            'is_active' => true,
        ]);
        $espresso = $makeCoffee('Espresso', 30000);
        $latte = $makeCoffee('Latte', 10000);

        $products = app(MenuProductRetriever::class)->retrieve('What is the cheapest coffee?');

        $this->assertSame([$latte->id, $espresso->id], $products->pluck('id')->all());
    }

    public function test_it_retrieves_only_chocolate_desserts_and_all_waffles_for_comparison(): void
    {
        $category = $this->makeCategory([
            'name_en' => 'Desserts',
            'name_ar' => 'حلويات',
            'slug' => 'desserts',
        ]);
        $makeDessert = fn (string $name, string $description): Product => Product::create([
            'category_id' => $category->id,
            'name_en' => $name,
            'name_ar' => $name,
            'description_en' => $description,
            'price' => 25000,
            'is_active' => true,
        ]);
        $chocolate = $makeDessert('Chocolate Waffle', 'Chocolate waffle with cocoa.');
        $strawberry = $makeDessert('Strawberry Waffle', 'Waffle with strawberry and cream.');
        $lotus = $makeDessert('Lotus Waffle', 'Waffle with Lotus spread.');
        $retriever = app(MenuProductRetriever::class);

        $chocolateResults = $retriever->retrieve('Find a chocolate dessert');
        $waffleResults = $retriever->retrieve('Compare two waffles');

        $this->assertSame([$chocolate->id], $chocolateResults->pluck('id')->all());
        $this->assertEqualsCanonicalizing(
            [$chocolate->id, $strawberry->id, $lotus->id],
            $waffleResults->pluck('id')->all(),
        );
    }

    public function test_it_finds_alternatives_using_the_previous_recommendation_context(): void
    {
        $category = $this->makeCategory([
            'name_en' => 'Waffles',
            'name_ar' => 'وافل',
            'slug' => 'waffles',
        ]);
        $makeWaffle = fn (string $name, int $price): Product => Product::create([
            'category_id' => $category->id,
            'name_en' => $name,
            'name_ar' => $name,
            'description_en' => 'A chocolate waffle.',
            'price' => $price,
            'is_active' => true,
        ]);
        $first = $makeWaffle('Chocolate Waffle', 30000);
        $cheaper = $makeWaffle('Dark Chocolate Waffle', 22000);
        $tea = $this->makeProduct(12000, [
            'name_en' => 'Black Tea',
            'category' => ['name_en' => 'Tea', 'name_ar' => 'شاي', 'slug' => 'tea'],
        ]);

        $products = app(MenuProductRetriever::class)->retrieve(
            'show me a cheaper one',
            [['role' => 'user', 'content' => 'I want a chocolate waffle.']],
            [$first->id],
        );

        $this->assertSame([$cheaper->id], $products->pluck('id')->all());
        $this->assertNotContains($tea->id, $products->pluck('id')->all());
    }

    public function test_it_retrieves_a_similar_product_without_repeating_the_previous_recommendation(): void
    {
        $category = $this->makeCategory([
            'name_en' => 'Waffles',
            'name_ar' => 'وافل',
            'slug' => 'waffles',
        ]);
        $strawberry = Product::create([
            'category_id' => $category->id,
            'name_en' => 'Strawberry Waffle',
            'name_ar' => 'وافل بالفراولة',
            'description_en' => 'Waffle with strawberry and cream.',
            'price' => 25000,
            'is_active' => true,
        ]);
        $berry = Product::create([
            'category_id' => $category->id,
            'name_en' => 'Berry Waffle',
            'name_ar' => 'وافل بالتوت',
            'description_en' => 'Waffle with strawberry and raspberry.',
            'price' => 27000,
            'is_active' => true,
        ]);

        $products = app(MenuProductRetriever::class)->retrieve(
            'Show me something similar',
            [['role' => 'user', 'content' => 'I want a strawberry waffle.']],
            [$strawberry->id],
        );

        $this->assertSame([$berry->id], $products->pluck('id')->all());
    }

    public function test_it_returns_no_recommendations_for_unknown_or_unavailable_items(): void
    {
        $unavailable = $this->makeProduct(16000, [
            'name_en' => 'Dragonfruit Latte',
            'name_ar' => 'لاتيه دراغون فروت',
            'category' => ['name_en' => 'Coffee', 'name_ar' => 'قهوة'],
        ]);
        $unavailable->update(['stock_quantity' => 0]);

        $retriever = app(MenuProductRetriever::class);

        $this->assertTrue($retriever->retrieve('Dragonfruit Latte')->isEmpty());
        $this->assertTrue($retriever->retrieve('Cheese mooncake')->isEmpty());
    }

    public function test_an_explicit_topic_change_does_not_mix_old_conversation_terms_into_retrieval(): void
    {
        $waffle = $this->makeProduct(30000, [
            'name_en' => 'Chocolate Waffle',
            'name_ar' => 'وافل بالشوكولا',
            'category' => ['name_en' => 'Waffles', 'name_ar' => 'وافل'],
        ]);
        $coffee = $this->makeProduct(18000, [
            'name_en' => 'Latte',
            'name_ar' => 'لاتيه',
            'category' => ['name_en' => 'Coffee', 'name_ar' => 'قهوة'],
        ]);

        $products = app(MenuProductRetriever::class)->retrieve(
            'Actually, I want coffee instead.',
            [['role' => 'user', 'content' => 'I want a chocolate waffle.']],
            [$waffle->id],
        );

        $this->assertContains($coffee->id, $products->pluck('id')->all());
        $this->assertNotContains($waffle->id, $products->pluck('id')->all());
    }

    public function test_it_does_not_assume_a_product_is_milk_free_from_an_omitted_ingredient(): void
    {
        $coffee = $this->makeProduct(18000, [
            'name_en' => 'Americano',
            'name_ar' => 'أمريكانو',
            'description_en' => 'Espresso with hot water.',
            'description_ar' => 'إسبريسو مع ماء ساخن.',
            'category' => ['name_en' => 'Coffee', 'name_ar' => 'قهوة'],
        ]);

        $products = app(MenuProductRetriever::class)->retrieve('Strong coffee without milk');

        $this->assertNotContains($coffee->id, $products->pluck('id')->all());
    }
}
