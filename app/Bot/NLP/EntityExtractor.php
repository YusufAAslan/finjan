<?php

namespace App\Bot\NLP;

use App\Models\Product;

/**
 * Finds the products and categories a message mentions, using active product/category
 * names plus aliases: misspelled words are first corrected to the nearest known word,
 * then the longest exact name wins; failing that, items sharing the most words do.
 */
class EntityExtractor
{
    public function __construct(private Knowledge $knowledge) {}

    /** @return array{products: list<int>, categories: list<int>, unavailable: list<int>} unavailable = category ids to suggest from */
    public function extract(string $text): array
    {
        $knowledge = $this->knowledge->snapshot();
        $normalized = Normalizer::normalize($text);
        $found = ['product' => [], 'category' => [], 'unavailable' => []];

        foreach (array_filter([$normalized, ArabiziTransliterator::transliterate($normalized)]) as $candidate) {
            $tokens = array_map(fn ($t) => $this->correct($t, $knowledge), array_values(array_filter(
                $this->knowledge->tokens($candidate),
                fn ($t) => ! isset($knowledge['stopwords'][$t]),
            )));

            [$exact, $leftover] = $this->exactNames($tokens, $knowledge['index']);
            foreach ($exact as [$type, $id]) {
                $found[$type][$id] = $id;
            }

            if ($found['product'] === [] && $found['unavailable'] === [] && $leftover !== []) {
                foreach ($this->sharedWords($leftover, $knowledge, $found['category']) as $id) {
                    $found['product'][$id] = $id;
                }
            }
        }

        return [
            'products' => array_slice(array_values($found['product']), 0, config('bot.max_products')),
            'categories' => array_values($found['category']),
            'unavailable' => array_values($found['unavailable']),
        ];
    }

    /** Greedy longest-first n-gram lookup (up to 4 words). Returns matches and unmatched tokens. */
    private function exactNames(array $tokens, array $index): array
    {
        $matches = [];
        $leftover = [];

        for ($i = 0; $i < count($tokens); $i++) {
            for ($n = min(4, count($tokens) - $i); $n >= 1; $n--) {
                $gram = implode(' ', array_slice($tokens, $i, $n));
                if (isset($index[$gram])) {
                    array_push($matches, ...$index[$gram]);
                    $i += $n - 1;

                    continue 2;
                }
            }
            $leftover[] = $tokens[$i];
        }

        return [$matches, $leftover];
    }

    /** Products sharing the most known words with the message, limited to matched categories if any. */
    private function sharedWords(array $tokens, array $knowledge, array $categories): array
    {
        $scores = [];
        foreach (array_unique($tokens) as $token) {
            if (isset($knowledge['keyword_words'][$token])) {
                continue;
            }
            foreach ($knowledge['entity_tokens'][$token] ?? [] as [$type, $id]) {
                if ($type === 'product') {
                    $scores[$id] = ($scores[$id] ?? 0) + 1;
                }
            }
        }

        if ($categories !== [] && $scores !== []) {
            $scores = array_intersect_key($scores, array_flip(Product::whereIn('category_id', $categories)->pluck('id')->all()));
        }

        return $scores === [] ? [] : array_keys($scores, max($scores), true);
    }

    private function correct(string $token, array $knowledge): string
    {
        if (isset($knowledge['vocabulary'][$token]) || Fuzzy::allowed($token) === 0) {
            return $token;
        }

        $best = null;
        $bestDistance = PHP_INT_MAX;
        foreach (array_keys($knowledge['entity_words']) as $known) {
            $distance = Fuzzy::within($token, (string) $known);
            if ($distance !== null && $distance < $bestDistance) {
                [$best, $bestDistance] = [(string) $known, $distance];
            }
        }

        return $best ?? $token;
    }
}
