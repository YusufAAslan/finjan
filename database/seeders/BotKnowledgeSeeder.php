<?php

namespace Database\Seeders;

use App\Bot\NLP\Knowledge;
use App\Bot\NLP\Normalizer;
use App\Models\BotIntent;
use App\Models\BotKeyword;
use App\Models\BotStopword;
use App\Models\Category;
use App\Models\CategoryAlias;
use App\Models\Product;
use App\Models\ProductAlias;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Chat bot knowledge (intents, keywords, aliases, stopwords) from database/seeders/data/bot.
 *
 * Idempotent and production-safe: upserts only, never truncates, never touches
 * keywords/aliases added from the admin panel.
 *
 *   php artisan db:seed --class=BotKnowledgeSeeder --force
 */
class BotKnowledgeSeeder extends Seeder
{
    public function run(): void
    {
        $data = fn (string $file) => require database_path("seeders/data/bot/$file.php");

        DB::transaction(function () use ($data) {
            foreach ($data('intents') as $key => $intent) {
                $model = BotIntent::updateOrCreate(['key' => $key], [
                    'description' => $intent['description'],
                    'tool' => $intent['tool'],
                    'priority' => $intent['priority'],
                ]);

                foreach ($intent['keywords'] as $language => $items) {
                    foreach ($items as $item) {
                        [$phrase, $weight, $type] = array_pad((array) $item, 3, null);
                        BotKeyword::updateOrCreate(['phrase_normalized' => Normalizer::normalize($phrase)], [
                            'intent_id' => $model->id,
                            'phrase' => $phrase,
                            'language' => $language,
                            'weight' => $weight ?? 1.0,
                            'match_type' => $type ?? (str_contains(trim($phrase), ' ') ? 'phrase' : 'word'),
                        ]);
                    }
                }
            }

            $aliases = $data('aliases');
            $this->aliases(ProductAlias::class, 'product_id', Product::pluck('id', 'name_en'), $aliases['products']);
            $this->aliases(CategoryAlias::class, 'category_id', Category::pluck('id', 'slug'), $aliases['categories']);

            foreach ($data('stopwords') as $language => $words) {
                foreach ($words as $word) {
                    BotStopword::updateOrCreate(['word_normalized' => Normalizer::normalize($word)], ['word' => $word, 'language' => $language]);
                }
            }
        });

        app(Knowledge::class)->flush();
        $this->command?->info('Bot knowledge seeded: '.BotKeyword::count().' keywords, '.ProductAlias::count().' product aliases.');
    }

    /** @param  class-string<ProductAlias|CategoryAlias>  $model */
    private function aliases(string $model, string $foreignKey, $ids, array $entries): void
    {
        foreach ($entries as $owner => $aliases) {
            if (! isset($ids[$owner])) {
                $this->command?->warn("Bot alias skipped — not in catalog: $owner");

                continue;
            }

            foreach ($aliases as $alias) {
                $model::updateOrCreate(
                    [$foreignKey => $ids[$owner], 'alias_normalized' => Normalizer::normalize($alias)],
                    ['alias' => $alias, 'language' => Normalizer::language($alias)],
                );
            }
        }
    }
}
