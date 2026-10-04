<?php

namespace Tests\Feature\Bot;

use App\Bot\Bot;
use App\Models\BotIntent;
use App\Models\BotKeyword;
use App\Models\Product;
use App\Models\ProductAlias;
use Database\Seeders\BotKnowledgeSeeder;
use Tests\AuditTestCase;

class BotAdminTest extends AuditTestCase
{
    public function test_only_admins_can_manage_bot_knowledge(): void
    {
        $this->get(route('admin.bot.index'))->assertRedirect(route('login'));
        $this->actingAs($this->makeUser(['role' => 'staff']))->get(route('admin.bot.index'))->assertForbidden();
        $this->actingAs($this->makeUser(['role' => 'member']))->post(route('admin.bot.keywords.store'))->assertForbidden();

        $this->seed(BotKnowledgeSeeder::class);
        $this->actingAs($this->makeUser(['role' => 'admin']))->get(route('admin.bot.index'))
            ->assertOk()->assertSee('greeting');
    }

    public function test_admin_keyword_and_alias_changes_take_effect_immediately(): void
    {
        $this->seed(BotKnowledgeSeeder::class);
        $admin = $this->makeUser(['role' => 'admin']);
        $product = Product::create(['category_id' => $this->makeCategory()->id, 'name_ar' => 'كرواسان', 'name_en' => 'Croissant', 'price' => 20000, 'is_active' => true]);
        $bot = fn (string $text) => app(Bot::class)->understand($text);

        $this->assertSame('unknown', $bot('كتالوج الربيع')->intent);
        $this->actingAs($admin)->post(route('admin.bot.keywords.store'), [
            'intent_id' => BotIntent::where('key', 'menu')->value('id'), 'phrase' => 'كتالوج الربيع', 'weight' => 1, 'match_type' => 'phrase',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame('menu', $bot('كتالوج الربيع')->intent);

        $this->actingAs($admin)->post(route('admin.bot.aliases.store'), ['product_id' => $product->id, 'alias' => 'كرواسون'])->assertRedirect();
        $this->assertSame([$product->id], $bot('بدي كرواسون')->entities['products']);

        $keyword = BotKeyword::where('phrase', 'كتالوج الربيع')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.bot.keywords.destroy', $keyword))->assertRedirect();
        $this->assertSame('unknown', $bot('كتالوج الربيع')->intent);
        $this->assertModelMissing($keyword);

        $this->actingAs($admin)->delete(route('admin.bot.aliases.destroy', ProductAlias::where('alias', 'كرواسون')->firstOrFail()))->assertRedirect();
        $this->assertDatabaseMissing('product_aliases', ['alias' => 'كرواسون']);
    }

    public function test_keyword_validation_rejects_duplicates_after_normalisation(): void
    {
        $this->seed(BotKnowledgeSeeder::class);
        $admin = $this->makeUser(['role' => 'admin']);
        $base = ['intent_id' => BotIntent::where('key', 'menu')->value('id'), 'weight' => 1, 'match_type' => 'word'];

        $count = BotKeyword::count();
        $post = fn (array $input) => $this->actingAs($admin)->post(route('admin.bot.keywords.store'), $input + $base);

        $post(['phrase' => 'مَرْحَبا!'])->assertInvalid(['phrase' => 'taken']);
        $post(['phrase' => '!!'])->assertInvalid('phrase');
        $post(['phrase' => 'كتالوج', 'match_type' => 'regex'])->assertInvalid('match_type');
        $post(['phrase' => 'كتالوج', 'weight' => 50])->assertInvalid('weight');
        $this->assertSame($count, BotKeyword::count());
    }
}
