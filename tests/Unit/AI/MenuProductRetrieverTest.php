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

    public function test_it_retrieves_the_iced_americano_for_arabic_temperature_variants(): void
    {
        $catalog = $this->makeColdCatalog();
        $retriever = app(MenuProductRetriever::class);

        foreach ([
            'أمريكانو مجمدة',
            'أمريكانو مجمد',
            'أمريكانو باردة',
            'عندكم أمريكانو بارد؟',
            'أمريكانو مثلج',
            'أمريكانو مثلجة',
        ] as $question) {
            $products = $retriever->retrieve($question);

            $this->assertContains($catalog['iced_americano']->id, $products->pluck('id')->all(), $question);
            $this->assertNotContains($catalog['hot_americano']->id, $products->pluck('id')->all(), $question);
        }
    }

    public function test_cold_beverage_and_cold_coffee_searches_use_catalog_categories(): void
    {
        $catalog = $this->makeColdCatalog();
        $retriever = app(MenuProductRetriever::class);

        foreach (['مشروبات باردة', 'شو عندكم من مشروبات باردة؟'] as $question) {
            $coldBeverages = $retriever->retrieve($question)->pluck('id')->all();
            $this->assertContains($catalog['iced_americano']->id, $coldBeverages, $question);
            $this->assertContains($catalog['cola']->id, $coldBeverages, $question);
            $this->assertContains($catalog['mandarin']->id, $coldBeverages, $question);
        }

        foreach (['قهوة باردة', 'كوفي بارد', 'Iced coffee', 'Cold coffee', 'soğuk kahve', 'buzlu kahve'] as $question) {
            $products = $retriever->retrieve($question)->pluck('id')->all();

            $this->assertContains($catalog['iced_americano']->id, $products, $question);
            $this->assertContains($catalog['iced_latte']->id, $products, $question);
            $this->assertNotContains($catalog['hot_americano']->id, $products, $question);
            $this->assertNotContains($catalog['cola']->id, $products, $question);
        }
    }

    public function test_vague_cold_and_refreshing_request_uses_supported_cold_menu_items(): void
    {
        $catalog = $this->makeColdCatalog();
        $retriever = app(MenuProductRetriever::class);

        $this->assertContains($catalog['iced_americano']->id, $retriever->retrieve('شي بارد')->pluck('id')->all());
        $this->assertNotEmpty($retriever->retrieve('بدي شي بارد'), 'cold without refreshing');
        $this->assertNotEmpty($retriever->retrieve('بدي شي منعش'), 'refreshing without cold');
        $products = $retriever->retrieve('بدي شي بارد ومنعش');

        $this->assertNotEmpty($products);
        $this->assertContains($catalog['iced_americano']->id, $products->pluck('id')->all());
        $this->assertContains($catalog['cola']->id, $products->pluck('id')->all());
        $this->assertNotContains($catalog['hot_americano']->id, $products->pluck('id')->all());
    }

    public function test_follow_up_americano_inherits_the_previous_cold_drink_intent(): void
    {
        $catalog = $this->makeColdCatalog();

        foreach ([
            [
                'طيب أمريكانو؟',
                'شو عندكم من مشروبات باردة؟',
                'عندنا عدة خيارات باردة.',
            ],
            [
                'What about Americano?',
                'Do you have something cold?',
                'There are several cold choices.',
            ],
        ] as [$question, $previousQuestion, $previousReply]) {
            $products = app(MenuProductRetriever::class)->retrieve(
                $question,
                [
                    ['role' => 'user', 'content' => $previousQuestion],
                    ['role' => 'assistant', 'content' => $previousReply],
                ],
                [$catalog['cola']->id],
            );

            $this->assertContains($catalog['iced_americano']->id, $products->pluck('id')->all(), $question);
            $this->assertNotContains($catalog['hot_americano']->id, $products->pluck('id')->all(), $question);
        }
    }

    public function test_complete_cold_beverage_query_does_not_inherit_a_previous_specific_product_filter(): void
    {
        $catalog = $this->makeColdCatalog();

        $products = app(MenuProductRetriever::class)->retrieve(
            'مشروبات باردة',
            [
                ['role' => 'user', 'content' => 'أمريكانو مجمدة'],
                ['role' => 'assistant', 'content' => 'لم أتمكن من تأكيد ذلك.'],
            ],
        );

        $this->assertContains($catalog['iced_americano']->id, $products->pluck('id')->all());
        $this->assertContains($catalog['cola']->id, $products->pluck('id')->all());
        $this->assertContains($catalog['mandarin']->id, $products->pluck('id')->all());
    }

    public function test_arabic_and_english_iced_americano_names_match_the_same_real_product(): void
    {
        $catalog = $this->makeColdCatalog();
        $retriever = app(MenuProductRetriever::class);

        foreach ([
            'أمريكانو مجمدة',
            'أمريكانو باردة',
            'Iced Americano',
            'Iced Ameri',
            'Buzlu Americano',
        ] as $question) {
            $this->assertSame(
                [$catalog['iced_americano']->id],
                $retriever->retrieve($question)->pluck('id')->all(),
                $question,
            );
        }
    }

    public function test_cold_coffee_without_milk_is_not_assumed_from_an_ingredient_list(): void
    {
        $catalog = $this->makeColdCatalog();

        $products = app(MenuProductRetriever::class)->retrieve('بدي قهوة باردة بدون حليب');

        $this->assertNotContains($catalog['iced_americano']->id, $products->pluck('id')->all());
        $this->assertNotContains($catalog['iced_latte']->id, $products->pluck('id')->all());
    }

    private function makeColdCatalog(): array
    {
        $icedCoffee = $this->makeCategory([
            'name_en' => 'Iced Coffee',
            'name_ar' => 'القهوة الباردة',
            'slug' => 'iced-coffee',
        ]);
        $chilledDrinks = $this->makeCategory([
            'name_en' => 'Chilled Soft Drinks',
            'name_ar' => 'مشروبات من البراد',
            'slug' => 'chilled-soft-drinks',
        ]);
        $hotCoffee = $this->makeCategory([
            'name_en' => 'Hot Coffee',
            'name_ar' => 'القهوة الساخنة',
            'slug' => 'hot-coffee',
        ]);
        $make = fn (int $price, array $attributes, int $categoryId): Product => Product::create([
            ...$attributes,
            'category_id' => $categoryId,
            'price' => $price,
            'is_active' => true,
        ]);
        $icedAmericano = $make(22000, [
            'name_en' => 'Iced Americano',
            'name_ar' => 'آيسد أمريكانو',
            'description_en' => '1–2 espresso shots over ice with 120–180 ml cold water.',
            'description_ar' => '1–2 إسبريسو مع ثلج و120–180 مل ماء بارد.',
        ], $icedCoffee->id);
        $icedLatte = $make(28000, [
            'name_en' => 'Iced Latte',
            'name_ar' => 'آيسد لاتيه',
            'description_en' => '1–2 espresso shots over ice with 180 ml cold milk.',
            'description_ar' => '1–2 إسبريسو مع ثلج و180 مل حليب بارد.',
        ], $icedCoffee->id);
        $cola = $make(10000, [
            'name_en' => 'Cola',
            'name_ar' => 'كولا',
            'description_en' => 'Chilled cola soft drink from the fridge.',
            'description_ar' => 'مشروب غازي كولا مثلّج من البراد.',
        ], $chilledDrinks->id);
        $mandarin = $make(10000, [
            'name_en' => 'Mandarin',
            'name_ar' => 'مندرين',
            'description_en' => 'Sparkling mandarin soft drink.',
            'description_ar' => 'مشروب غازي بنكهة المندرين.',
        ], $chilledDrinks->id);
        $hotAmericano = $make(18000, [
            'name_en' => 'Americano',
            'name_ar' => 'أمريكانو',
            'description_en' => '1–2 espresso shots lengthened with hot water.',
            'description_ar' => '1–2 شوت إسبريسو مع ماء ساخن.',
        ], $hotCoffee->id);

        return [
            'iced_americano' => $icedAmericano,
            'iced_latte' => $icedLatte,
            'cola' => $cola,
            'mandarin' => $mandarin,
            'hot_americano' => $hotAmericano,
        ];
    }
}
