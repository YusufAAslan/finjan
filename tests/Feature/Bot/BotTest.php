<?php

namespace Tests\Feature\Bot;

use App\Bot\Bot;
use App\Bot\NLP\Knowledge;
use App\Bot\NLP\Normalizer;
use App\Models\BotIntent;
use App\Models\BotKeyword;
use App\Models\BotStopword;
use App\Models\Product;
use App\Models\ProductAlias;
use Database\Seeders\BotKnowledgeSeeder;
use Database\Seeders\MenuCatalogSeeder;
use Database\Seeders\RewardSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\AuditTestCase;

class BotTest extends AuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MenuCatalogSeeder::class, RewardSeeder::class, BotKnowledgeSeeder::class]);
    }

    private function bot(): Bot
    {
        return app(Bot::class);
    }

    public function test_dataset_accuracy_is_at_least_90_percent(): void
    {
        $sentences = require base_path('tests/Fixtures/bot/sentences.php');
        $names = Product::pluck('name_en', 'id');
        $failures = [];

        foreach ($sentences as $row) {
            [$text, $intent, $product] = $row + [2 => null];
            $match = $this->bot()->understand($text);
            $found = array_map(fn ($id) => $names[$id], $match->entities['products']);
            $fallback = in_array($intent, HeldOutTest::FALLBACK, true) && in_array($match->intent, HeldOutTest::FALLBACK, true);
            if (($match->intent !== $intent && ! $fallback) || ($product !== null && ! in_array($product, $found, true))) {
                $failures[] = sprintf('%s → %s (%.2f) [%s], expected %s %s', $text, $match->intent, $match->confidence, implode(', ', $found), $intent, $product);
            }
        }

        $accuracy = 1 - count($failures) / count($sentences);
        fwrite(STDERR, sprintf("\nBot dataset accuracy: %.1f%% (%d/%d)\n%s\n", $accuracy * 100, count($sentences) - count($failures), count($sentences), implode("\n", $failures)));

        $this->assertGreaterThanOrEqual(80, count($sentences));
        $this->assertGreaterThanOrEqual(0.9, $accuracy);
    }

    public function test_every_intent_has_at_least_five_dataset_sentences(): void
    {
        $counts = array_count_values(array_column(array_merge(
            require base_path('tests/Fixtures/bot/sentences.php'),
            require base_path('tests/Fixtures/bot/heldout_sentences.php'),
        ), 1));

        foreach (BotIntent::pluck('key') as $intent) {
            $this->assertGreaterThanOrEqual(5, $counts[$intent] ?? 0, "Intent $intent needs ≥ 5 test sentences");
        }
    }

    public function test_product_reply_contains_live_price_in_the_customer_language(): void
    {
        $ar = $this->bot()->reply(null, 'قديش سعر اللاتيه؟');
        $this->assertStringContainsString('• لاتيه — 28,000 ل.س', $ar['text']);

        $en = $this->bot()->reply(null, 'how much is the latte');
        $this->assertStringContainsString('• Latte — 28,000 SYP', $en['text']);

        $arabizi = $this->bot()->reply(null, 'kdeish el latte');
        $this->assertStringContainsString('• لاتيه — 28,000 ل.س', $arabizi['text']);
    }

    public function test_inactive_products_are_never_offered(): void
    {
        Product::where('name_en', 'Latte')->update(['is_active' => false]);
        app(Knowledge::class)->flush();

        $reply = $this->bot()->reply(null, 'قديش سعر اللاتيه؟');

        $this->assertStringNotContainsString('• لاتيه —', $reply['text']);
    }

    public function test_unknown_message_falls_back_to_buttons(): void
    {
        $reply = $this->bot()->reply(null, 'asdkjhasd qwe');

        $this->assertSame(trans('bot.not_understood', [], 'en'), $reply['text']);
        $this->assertSame(['menu', 'points', 'contact'], array_column($reply['buttons'], 'id'));
    }

    public function test_points_come_from_the_session_user_never_from_message_text(): void
    {
        $this->makeUser(['phone' => '0933123456', 'points_balance' => 999]);
        $me = $this->makeUser(['name' => 'Rami Test', 'points_balance' => 120]);

        $guest = $this->bot()->reply(null, 'نقاط رقم 0933123456');
        $this->assertStringNotContainsString('999', $guest['text']);
        $this->assertStringContainsString(route('login', ['lang' => 'ar']), $guest['text']);

        $mine = $this->bot()->reply($me, 'نقاط رقم 0933123456');
        $this->assertStringContainsString('120', $mine['text']);
        $this->assertStringNotContainsString('999', $mine['text']);

        $staff = $this->makeUser(['role' => 'staff', 'points_balance' => 50]);
        $this->assertStringNotContainsString('50', $this->bot()->reply($staff, 'my points')['text']);
    }

    public function test_quick_actions_skip_text_matching(): void
    {
        app()->setLocale('en');

        $this->assertStringContainsString('Hot Coffee', $this->bot()->reply(null, '', 'menu')['text']);
        $this->assertCount(3, $this->bot()->reply(null, '', 'welcome')['buttons']);
    }

    public function test_business_info_comes_from_config_or_says_unavailable(): void
    {
        $this->assertStringContainsString(trans('bot.contact_visit', [], 'ar'), $this->bot()->reply(null, 'ايمت بتفتحو؟')['text']);

        config(['business.contact.opening_hours' => '9am – 11pm', 'business.contact.phone' => '+963 11 000 0000']);
        $this->assertStringContainsString('9am – 11pm', $this->bot()->reply(null, 'ايمت بتفتحو؟')['text']);
        $this->assertStringContainsString('+963 11 000 0000', $this->bot()->reply(null, 'شو رقمكن')['text']);
    }

    public function test_bot_never_calls_external_services(): void
    {
        Http::fake();

        foreach (['مرحبا', 'قديش اللاتيه', 'how much is a mocha', 'shu 3ndkon', 'بدي احكي مع موظف'] as $text) {
            $this->bot()->reply(null, $text);
        }

        Http::assertNothingSent();
    }

    public function test_unmatched_messages_are_logged_only_when_enabled_and_anonymised(): void
    {
        $this->bot()->reply(null, 'Xyzzy Plugh', null, 'session-1');
        $this->assertDatabaseCount('bot_unmatched_logs', 0);

        config(['bot.log_unmatched' => true]);
        $this->bot()->reply(null, 'Xyzzy Plugh!', null, 'session-1');

        $row = DB::table('bot_unmatched_logs')->first();
        $this->assertSame('xyzzy plugh', $row->text_normalized);
        $this->assertSame(64, strlen($row->sender_hash));
        $this->assertStringNotContainsString('session-1', $row->sender_hash);
    }

    public function test_seeder_is_idempotent_and_keeps_admin_entries(): void
    {
        $custom = BotKeyword::create(['intent_id' => BotIntent::where('key', 'menu')->value('id'), 'phrase' => 'كتالوج', 'language' => 'ar']);
        $counts = [BotIntent::count(), BotKeyword::count(), ProductAlias::count(), BotStopword::count()];

        $this->seed(BotKnowledgeSeeder::class);

        $this->assertSame($counts, [BotIntent::count(), BotKeyword::count(), ProductAlias::count(), BotStopword::count()]);
        $this->assertModelExists($custom);
    }

    public function test_seed_data_quality(): void
    {
        $seen = [];
        foreach (require database_path('seeders/data/bot/intents.php') as $intent => $data) {
            foreach ($data['keywords'] as $items) {
                foreach ($items as $item) {
                    $phrase = Normalizer::normalize(is_array($item) ? $item[0] : $item);
                    $this->assertGreaterThanOrEqual(2, mb_strlen($phrase), "Too short in $intent: '$phrase'");
                    $this->assertArrayNotHasKey($phrase, $seen, "'$phrase' is in both {$intent} and ".($seen[$phrase] ?? ''));
                    $seen[$phrase] = $intent;
                }
            }
        }

        $stopwords = array_map(Normalizer::normalize(...), array_merge(...array_values(require database_path('seeders/data/bot/stopwords.php'))));
        foreach (['قديش', 'اديش', 'كم', 'بكم', 'وين', 'شو', 'ليش', 'متى', 'what', 'how', 'where', 'when'] as $question) {
            $this->assertNotContains($question, $stopwords);
        }
    }

    public function test_chat_endpoint_validates_and_replies_in_json(): void
    {
        $this->postJson(route('chat'), ['message' => 'how much is the latte'])
            ->assertOk()->assertJsonStructure(['text', 'buttons'])
            ->assertJsonPath('text', fn ($text) => str_contains($text, 'Latte — 28,000'));

        $this->postJson(route('chat'), ['action' => 'menu'])->assertOk();
        $this->postJson(route('chat'), ['action' => 'drop_tables'])->assertUnprocessable();
        $this->postJson(route('chat'), ['message' => str_repeat('a', 501)])->assertUnprocessable();
    }
}
