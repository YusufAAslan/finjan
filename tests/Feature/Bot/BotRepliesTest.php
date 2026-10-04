<?php

namespace Tests\Feature\Bot;

use App\Bot\Bot;
use App\Bot\NLP\Knowledge;
use App\Models\Product;
use Database\Seeders\BotKnowledgeSeeder;
use Database\Seeders\MenuCatalogSeeder;
use Database\Seeders\RewardSeeder;
use Illuminate\Support\Carbon;
use Tests\AuditTestCase;

class BotRepliesTest extends AuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MenuCatalogSeeder::class, RewardSeeder::class, BotKnowledgeSeeder::class]);
    }

    private function ask(string $message): string
    {
        return app(Bot::class)->reply(null, $message)['text'];
    }

    public function test_known_but_unavailable_item_suggests_up_to_three_from_the_same_category(): void
    {
        $text = $this->ask('عندكن ماتشا؟');

        $this->assertStringContainsString('مو متوفر', $text);
        $this->assertStringContainsString(route('menu', ['lang' => 'ar']), $text);
        $this->assertSame(3, substr_count($text, '•'));
        $this->assertStringContainsString('شاي', $text);
    }

    public function test_contents_questions_show_the_description_and_real_items_beat_the_unavailable_list(): void
    {
        $mocha = Product::where('name_en', 'Mocha')->first();
        $this->assertStringContainsString($mocha->description_ar, $this->ask('شو محتويات الموكا'));

        $kunafa = Product::create([
            'category_id' => $mocha->category_id, 'name_ar' => 'كنافة نابلسية', 'name_en' => 'Nabulsi Kunafa',
            'description_ar' => 'كنافة بالجبن العكاوي والقشطة.', 'description_en' => 'Kunafa with Akkawi cheese.',
            'price' => 28000, 'is_active' => true, 'sort_order' => 99,
        ]);
        app(Knowledge::class)->flush();

        $this->assertStringContainsString($kunafa->description_ar, $this->ask('شو محتويات الكنافة'));
    }

    public function test_contact_block_has_phone_whatsapp_hours_and_open_status(): void
    {
        config([
            'business.contact.phone' => '+963 11 000 0000',
            'business.contact.whatsapp' => '+963 933 123 456',
            'business.contact.opening_hours' => '9am – 12am',
            'business.hours.opens_at' => '09:00',
            'business.hours.closes_at' => '00:00',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-04 10:00', 'Asia/Damascus'));
        $open = $this->ask('بدي احكي مع موظف');
        $this->assertStringContainsString('+963 11 000 0000', $open);
        $this->assertStringContainsString('https://wa.me/963933123456', $open);
        $this->assertStringContainsString('9am – 12am', $open);
        $this->assertStringContainsString(trans('bot.open_now', [], 'ar'), $open);

        Carbon::setTestNow(Carbon::parse('2026-10-04 03:00', 'Asia/Damascus'));
        $this->assertStringContainsString(trans('bot.closed_now', [], 'ar'), $this->ask('بدي احكي مع موظف'));
    }

    public function test_follow_up_reuses_the_last_product_in_the_session_only(): void
    {
        $this->assertStringContainsString(trans('bot.ask_product', ['url' => route('menu', ['lang' => 'ar'])], 'ar'), $this->ask('وهاد قديش؟'));

        $this->ask('بدي موكا');
        $this->assertStringContainsString('• موكا —', $this->ask('وهاد قديش؟'));
        $this->assertStringContainsString('• موكا —', $this->ask('والكبير؟'));
    }

    public function test_language_switch_applies_to_the_rest_of_the_session(): void
    {
        $this->assertSame(trans('bot.language_switched', [], 'en'), $this->ask('english please'));
        $this->assertStringContainsString('Latte — 28,000 SYP', $this->ask('قديش اللاتيه'));
    }

    public function test_allergy_questions_always_go_to_staff_with_a_disclaimer(): void
    {
        $text = $this->ask('الوافل فيه بيض؟');

        $this->assertStringStartsWith('⚠️', $text);
        $this->assertStringNotContainsString(' — ', $text);
    }

    public function test_gibberish_and_insults_get_a_calm_reply_without_echo(): void
    {
        $gibberish = app(Bot::class)->reply(null, '😂😂😂');
        $this->assertSame(trans('bot.empty_or_gibberish', [], app()->getLocale()), $gibberish['text']);
        $this->assertCount(3, $gibberish['buttons']);

        $this->assertStringNotContainsString('stupid', $this->ask('you are stupid'));
    }

    public function test_greeting_plus_request_answers_the_request_with_a_greeting_prefix(): void
    {
        config(['business.contact.address' => 'دمشق، المزة']);

        $text = $this->ask('مرحبا، وين المحل؟');

        $this->assertStringStartsWith(trans('bot.greeting_prefix', [], 'ar'), $text);
        $this->assertStringContainsString('دمشق، المزة', $text);
    }

    public function test_recommendation_lists_three_active_featured_products(): void
    {
        $text = $this->ask('what do you recommend');
        $featured = Product::active()->featured()->pluck('name_en')->all();

        $this->assertSame(3, substr_count($text, '•'));
        preg_match_all('/• (.+?) —/u', $text, $names);
        $this->assertSame([], array_diff($names[1], $featured));
    }

    public function test_delivery_answer_follows_config(): void
    {
        $this->assertStringContainsString(trans('bot.contact_visit', [], 'ar'), $this->ask('في توصيل؟'));

        config(['business.delivery.available' => false]);
        $this->assertStringContainsString(trans('bot.delivery_no', ['url' => route('menu', ['lang' => 'en'])], 'en'), $this->ask('do you deliver'));

        config(['business.delivery.available' => true, 'business.delivery.area.ar' => 'المزة والمالكي']);
        $this->assertStringContainsString('المزة والمالكي', $this->ask('في توصيل؟'));
    }

    public function test_clitic_prefixes_and_synonyms_still_find_the_product(): void
    {
        $latte = Product::where('name_en', 'Latte')->value('id');
        $bot = app(Bot::class);

        foreach (['قديش واللاتيه', 'عاللاتيه', 'بدي باللاتيه', 'price of lattee'] as $text) {
            $this->assertContains($latte, $bot->understand($text)->entities['products'], $text);
        }
        $this->assertContains(Product::where('name_en', 'Chocolate Waffle')->value('id'), $bot->understand('وافل شوكولاته')->entities['products']);
    }
}
