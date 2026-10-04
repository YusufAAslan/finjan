<?php

namespace App\Bot\NLP;

use App\Models\BotIntent;
use App\Models\BotStopword;
use App\Models\Category;
use App\Models\CategoryAlias;
use App\Models\Product;
use App\Models\ProductAlias;
use Illuminate\Support\Facades\Cache;

/**
 * A cached, read-only snapshot of everything the matcher needs from the database:
 * intents + keywords, stopwords, and an index of active product/category names and aliases.
 */
class Knowledge
{
    public const CACHE_KEY = 'bot.knowledge';

    /** Arabic article/preposition prefixes, longest first. */
    private const ARTICLES = ['وال', 'بال', 'فال', 'كال', 'عال', 'لل', 'ال'];

    private const LETTER_PREFIXES = ['و', 'ب', 'ف', 'ل', 'ك', 'ع', 'م'];

    private ?array $snapshot = null;

    private ?array $synonyms = null;

    public function snapshot(): array
    {
        return $this->snapshot ??= Cache::remember(self::CACHE_KEY, config('bot.cache_ttl'), fn () => $this->build());
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->snapshot = null;
    }

    /**
     * Canonical tokens: articles ("ال", "بال", "عال"…) are always stripped; a one-letter prefix
     * ("و", "ب", "ع", "م"…) or an English plural "s" only when what remains is a known word;
     * café synonyms map to one spelling ("شوكولاته" → "شوكولا"), so "بالنوتيلا" → "نوتيلا".
     *
     * @return list<string>
     */
    public function tokens(string $normalized, ?array $vocabulary = null): array
    {
        $vocabulary ??= $this->snapshot()['vocabulary'];
        $synonyms = $this->synonyms();
        $tokens = [];

        foreach (Normalizer::tokens($normalized) as $token) {
            foreach (self::ARTICLES as $article) {
                if (str_starts_with($token, $article) && mb_strlen($token) - mb_strlen($article) >= 3) {
                    $token = mb_substr($token, mb_strlen($article));
                    break;
                }
            }

            $rest = mb_substr($token, 1);
            if (preg_match('/^[a-z]{3,}s$/', $token) && isset($vocabulary[substr($token, 0, -1)])) {
                $token = substr($token, 0, -1);
            } elseif (! isset($vocabulary[$token]) && ! isset($synonyms[$token]) && mb_strlen($rest) >= 3
                && in_array(mb_substr($token, 0, 1), self::LETTER_PREFIXES, true) && (isset($vocabulary[$rest]) || isset($synonyms[$rest]))) {
                $token = $rest;
            }

            array_push($tokens, ...explode(' ', $synonyms[$token] ?? $token));
        }

        return $tokens;
    }

    /** @return array<string, string> normalised variant → canonical spelling (config bot.synonyms) */
    private function synonyms(): array
    {
        return $this->synonyms ??= collect(config('bot.synonyms', []))
            ->flatMap(fn (array $variants, string $canonical) => array_fill_keys(
                array_map(Normalizer::normalize(...), $variants),
                Normalizer::normalize($canonical),
            ))->all();
    }

    private function build(): array
    {
        $intents = BotIntent::where('is_active', true)->with(['keywords' => fn ($q) => $q->where('is_active', true)])->get();
        $products = Product::active()->whereHas('category', fn ($q) => $q->where('is_active', true))->get(['id', 'name_ar', 'name_en']);
        $categories = Category::where('is_active', true)->get(['id', 'slug', 'name_ar', 'name_en']);
        $slugIds = $categories->pluck('id', 'slug');

        // [type, id, text, is official name]. "unavailable" = known item not on the menu (config bot.unavailable),
        // its id is the category to suggest alternatives from (0 if that category is gone).
        $entries = collect()
            ->concat($products->flatMap(fn ($p) => [['product', $p->id, $p->name_ar, true], ['product', $p->id, $p->name_en, true]]))
            ->concat(ProductAlias::whereIn('product_id', $products->pluck('id'))->get()->map(fn ($a) => ['product', $a->product_id, $a->alias, false]))
            ->concat($categories->flatMap(fn ($c) => [['category', $c->id, $c->name_ar, true], ['category', $c->id, $c->name_en, true]]))
            ->concat(CategoryAlias::whereIn('category_id', $categories->pluck('id'))->get()->map(fn ($a) => ['category', $a->category_id, $a->alias, false]))
            ->concat(collect(config('bot.unavailable', []))->flatMap(fn (array $names, string $slug) => array_map(
                fn ($name) => ['unavailable', $slugIds[$slug] ?? 0, $name, false], $names,
            )))
            ->map(fn ($e) => [$e[0], $e[1], Normalizer::normalize($e[2]), $e[3]]);

        // Re-normalised on build so rows saved under older normaliser rules still match.
        $keywords = $intents->flatMap(fn ($intent) => $intent->keywords->map(fn ($k) => [
            'intent' => $intent->key,
            'phrase' => Normalizer::normalize($k->phrase),
            'weight' => (float) $k->weight,
            'type' => $k->match_type,
            'language' => $k->language,
        ]));

        // The vocabulary is built from article-stripped tokens so the same rules apply to data and messages.
        $keywordWords = array_fill_keys($keywords->pluck('phrase')->flatMap(fn ($text) => $this->tokens($text, []))->unique()->all(), true);
        $vocabulary = $keywordWords + array_fill_keys($entries->pluck(2)->flatMap(fn ($text) => $this->tokens($text, []))->unique()->all(), true);

        // An "unavailable" name that is part of a real product name ("كنافه" in "كنافه نابلسيه") is dropped.
        $productNames = $entries->filter(fn ($e) => $e[0] === 'product' && $e[3])
            ->map(fn ($e) => ' '.implode(' ', $this->tokens($e[2], $vocabulary)).' ');

        // Partial (word-overlap) matching uses official names only; aliases must match whole.
        $index = [];
        $entityWords = [];
        $entityTokens = [];
        foreach ($entries as [$type, $id, $text, $official]) {
            $tokens = $this->tokens($text, $vocabulary);
            if ($type === 'unavailable' && $productNames->contains(fn ($name) => str_contains($name, ' '.implode(' ', $tokens).' '))) {
                continue;
            }
            $index[implode(' ', $tokens)][] = [$type, $id];
            foreach ($tokens as $token) {
                $entityWords[$token] = true;
                if ($official) {
                    $entityTokens[$token][$type.':'.$id] = [$type, $id];
                }
            }
        }

        return [
            'intents' => $intents->mapWithKeys(fn ($i) => [$i->key => ['priority' => $i->priority]])->all(),
            // Spellings that canonicalise to the same tokens ("بقديش" = "قديش") count once per intent.
            'keywords' => $keywords->map(fn ($k) => $k + ['tokens' => $this->tokens($k['phrase'], $vocabulary)])
                ->sortByDesc('weight')->unique(fn ($k) => $k['intent'].'|'.implode(' ', $k['tokens']))->values()->all(),
            'stopwords' => array_fill_keys(BotStopword::pluck('word')->map(Normalizer::normalize(...))->all(), true),
            'index' => $index,
            'entity_tokens' => array_map('array_values', $entityTokens),
            'entity_words' => $entityWords,
            // Single-word keywords ("سعر", "منيو") never count as a shared word with a product name.
            'keyword_words' => array_fill_keys($keywords->pluck('phrase')->reject(fn ($p) => str_contains($p, ' '))
                ->flatMap(fn ($text) => $this->tokens($text, []))->all(), true),
            'vocabulary' => $vocabulary,
        ];
    }
}
