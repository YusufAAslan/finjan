<?php

namespace App\AI;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class MenuProductRetriever
{
    public const MAX_PRODUCTS = 12;

    private const STOP_WORDS = [
        'a', 'about', 'actually', 'an', 'and', 'are', 'below', 'can', 'cheapest', 'cheaper', 'cheap',
        'budget', 'compare', 'do', 'find', 'for', 'güzel', 'guzel', 'have', 'i', 'in', 'is', 'least', 'less',
        'looking', 'lowest', 'max', 'me', 'more', 'my', 'of', 'on', 'options', 'or', 'please', 'there',
        'which',
        'price', 'recommend', 'show', 'some', 'something', 'tell', 'the', 'to', 'two', 'three',
        'first', 'second', 'under', 'want',
        'what', 'with', 'without', 'you', 'your', 'bi', 'syp', 'try', 'tl', 'lira',
        'another', 'instead', 'one', 'rather', 'same', 'similar', 'that', 'those', 'this',
        'انا', 'اريد', 'بدي', 'بدون', 'عندك', 'عندكم', 'في', 'لو', 'ممكن', 'من', 'مع',
        'هل', 'و', 'يا', 'من فضلك', 'لطفا', 'ارخص', 'اقل', 'ميزانيتي', 'تحت', 'بحدود',
        'شو', 'شي', 'رشحلي', 'اقترحلي', 'ليره', 'ليرات',
        'bana', 'bir', 'bütçe', 'butce', 'daha', 'en', 'fazla', 'guzel', 'lütfen', 'lutfen',
        'mi', 'misin', 'ne', 'öner', 'oner', 'tane', 'var', 'ucuz',
        'biri', 'bu', 'o', 'başka', 'baska',
    ];

    private const SYNONYM_GROUPS = [
        ['coffee', 'espresso', 'espressos', 'qahwa', 'kahve', 'قهوة', 'قهوه', 'اسبرسو', 'إسبريسو'],
        ['tea', 'çay', 'cay', 'شاي'],
        ['dessert', 'desserts', 'sweet', 'sweets', 'pastry', 'pastries', 'cake', 'cakes', 'waffle', 'waffles', 'tatlı', 'tatli', 'حلوى', 'حلويات', 'كعك', 'وافل'],
        ['waffle', 'waffles', 'وافل'],
        ['chocolate', 'choco', 'şokolata', 'çikolata', 'cikolata', 'شوكولا', 'شوكولاتة', 'كاكاو'],
        ['strawberry', 'strawberries', 'çilek', 'cilek', 'فراولة'],
        ['milk', 'milky', 'dairy', 'lactose', 'süt', 'sut', 'sütlü', 'sutlu', 'sütsüz', 'sutsuz', 'حليب', 'لبن'],
        ['sugar', 'sweetener', 'şeker', 'seker', 'şekersiz', 'sekersiz', 'سكر'],
        ['nuts', 'nut', 'hazelnut', 'almond', 'pistachio', 'fındık', 'findik', 'badem', 'مكسرات', 'بندق', 'لوز', 'فستق'],
        ['gluten', 'wheat', 'غلوتين', 'قمح'],
        ['strong', 'stronger', 'intense', 'double', 'concentrated', 'قوي', 'قوية', 'مركز', 'sert'],
        ['cold', 'iced', 'refreshing', 'بارد', 'باردة', 'مثلج', 'soğuk', 'soguk'],
        ['hot', 'warm', 'ساخن', 'ساخنة', 'دافئ', 'sıcak', 'sicak'],
    ];

    private const CONTEXTUAL_FOLLOW_UPS = [
        'another', 'cheaper', 'it', 'one', 'same', 'similar', 'that', 'those', 'this',
        'أرخص', 'بديل', 'غيره', 'مثل', 'مثله', 'نفسه', 'واحد', 'هاد', 'هي',
        'başka', 'benzer', 'daha', 'onu', 'o', 'ucuz',
    ];

    private const CHEAPER_TERMS = ['cheaper', 'less', 'أرخص', 'اقل', 'أقل', 'ucuz'];

    private const CHEAPEST_TERMS = ['cheapest', 'lowest', 'least', 'ارخص', 'أرخص', 'ucuz'];

    private const TOPIC_CHANGE_TERMS = [
        'actually', 'instead', 'rather', 'بدل', 'غير', 'غيرت رأيي', 'aslında', 'aslinda',
    ];

    private const NEGATION_TERMS = ['without', 'no', 'free', 'free from', 'بدون', 'بلا', 'دون', 'خالي', 'خالية'];

    public function retrieve(
        string $question,
        array $history = [],
        array $previousProductIds = [],
    ): Collection {
        $products = Product::query()
            ->with('category')
            ->active()
            ->orderBy('sort_order')
            ->get()
            ->reject(fn (Product $product): bool => $product->is_sold_out)
            ->values();

        if ($products->isEmpty()) {
            return collect();
        }

        $negativeGroups = $this->negativeGroups($question);
        if ($negativeGroups !== []) {
            $products = $products->filter(
                fn (Product $product): bool => $this->descriptionConfirmsNegativeConstraints($product, $negativeGroups)
            )->values();

            if ($products->isEmpty()) {
                return collect();
            }
        }

        $previousIds = collect($previousProductIds)
            ->filter(fn ($id): bool => is_int($id) && $id > 0)
            ->unique()
            ->all();
        $previousProducts = $products->filter(
            fn (Product $product): bool => in_array($product->id, $previousIds, true)
        );
        $pastQuestions = collect($history)
            ->filter(fn ($message): bool => is_array($message)
                && ($message['role'] ?? null) === 'user'
                && is_string($message['content'] ?? null))
            ->pluck('content')
            ->take(-4);
        $startsNewTopic = $this->hasAnyTerm($question, self::TOPIC_CHANGE_TERMS);
        $usesConversationContext = ! $startsNewTopic
            && ($this->isContextualFollowUp($question) || count($this->tokens($question)) <= 2)
            && ($pastQuestions->isNotEmpty() || $previousProducts->isNotEmpty());
        $contextualFollowUp = $usesConversationContext && $previousProducts->isNotEmpty();
        $query = collect([$question])
            ->merge($usesConversationContext ? $pastQuestions : [])
            ->implode(' ');
        $tokens = $this->tokens($query);
        $negativeTerms = collect($negativeGroups)->flatten()->unique()->all();
        $tokens = array_values(array_filter(
            $tokens,
            fn (string $token): bool => ! in_array($token, $negativeTerms, true)
        ));
        $terms = $this->expandedTerms($tokens);
        $requiredGroups = $this->requiredConceptGroups($tokens);

        if ($contextualFollowUp) {
            $terms = array_values(array_unique(array_merge(
                $terms,
                ...$previousProducts->map(fn (Product $product): array => $this->tokens(implode(' ', [
                    $product->name_en,
                    $product->name_ar,
                    $product->category?->name_en ?? '',
                    $product->category?->name_ar ?? '',
                    $product->description_en ?? '',
                    $product->description_ar ?? '',
                ])))->all(),
            )));
        }

        if ($terms === []) {
            return collect();
        }

        $budget = $this->budgetFromQuestion($question);
        $cheaperThanPrevious = $this->isCheaperRequest($question) && $previousProducts->isNotEmpty()
            ? $previousProducts->min(fn (Product $product): float => (float) $product->price)
            : null;
        $wantsCheapest = $this->hasAnyTerm($question, self::CHEAPEST_TERMS);
        $excludePrevious = $contextualFollowUp
            && ($this->hasAnyTerm($question, ['similar', 'another', 'alternative', 'بديل', 'غيره', 'مثل', 'benzer', 'başka'])
                || $cheaperThanPrevious !== null);

        return $products
            ->reject(fn (Product $product): bool => $excludePrevious && in_array($product->id, $previousIds, true))
            ->filter(fn (Product $product): bool => $budget === null || (float) $product->price <= $budget)
            ->filter(fn (Product $product): bool => $cheaperThanPrevious === null
                || (float) $product->price < $cheaperThanPrevious)
            ->filter(fn (Product $product): bool => $this->matchesAllGroups($product, $requiredGroups))
            ->map(fn (Product $product): array => [
                'product' => $product,
                'score' => $this->score($product, $terms)
                    + ($contextualFollowUp && $previousProducts->contains('category_id', $product->category_id) ? 4 : 0),
            ])
            ->filter(fn (array $candidate): bool => $candidate['score'] > 0)
            ->sort(function (array $left, array $right) use ($wantsCheapest, $cheaperThanPrevious): int {
                if ($wantsCheapest || $cheaperThanPrevious !== null) {
                    $priceOrder = (float) $left['product']->price <=> (float) $right['product']->price;
                    if ($priceOrder !== 0) {
                        return $priceOrder;
                    }
                }

                $scoreOrder = $right['score'] <=> $left['score'];
                if ($scoreOrder !== 0) {
                    return $scoreOrder;
                }

                return $left['product']->sort_order <=> $right['product']->sort_order;
            })
            ->take(self::MAX_PRODUCTS)
            ->pluck('product')
            ->values();
    }

    private function score(Product $product, array $terms): int
    {
        $name = $this->tokens($product->name_en.' '.$product->name_ar);
        $category = $this->tokens(implode(' ', [
            $product->category?->slug ?? '',
            $product->category?->name_en ?? '',
            $product->category?->name_ar ?? '',
        ]));
        $description = $this->tokens(($product->description_en ?? '').' '.($product->description_ar ?? ''));
        $score = 0;

        foreach ($terms as $term) {
            if (in_array($term, $name, true)) {
                $score += 6;
            }
            if (in_array($term, $category, true)) {
                $score += 5;
            }
            if (in_array($term, $description, true)) {
                $score += 2;
            }
        }

        return $score;
    }

    /**
     * @return list<list<string>>
     */
    private function requiredConceptGroups(array $tokens): array
    {
        $groups = [];

        foreach ($tokens as $token) {
            if (ctype_digit($token)) {
                continue;
            }

            $group = $this->synonymGroupFor($token);
            $group = $group !== [] ? $group : [$token];
            $groups[$group[0]] = $group;
        }

        return array_values($groups);
    }

    /**
     * @param  list<list<string>>  $groups
     */
    private function matchesAllGroups(Product $product, array $groups): bool
    {
        $productTerms = $this->tokens(implode(' ', [
            $product->name_en,
            $product->name_ar,
            $product->category?->slug ?? '',
            $product->category?->name_en ?? '',
            $product->category?->name_ar ?? '',
            $product->description_en ?? '',
            $product->description_ar ?? '',
        ]));

        foreach ($groups as $group) {
            if (array_intersect($group, $productTerms) === []) {
                return false;
            }
        }

        return true;
    }

    private function expandedTerms(array $tokens): array
    {
        $terms = $tokens;

        foreach ($tokens as $token) {
            foreach (self::SYNONYM_GROUPS as $group) {
                $normalizedGroup = array_map(fn (string $word): string => $this->normalize($word), $group);
                if (in_array($token, $normalizedGroup, true)) {
                    $terms = array_merge($terms, $normalizedGroup);
                }
            }
        }

        return array_values(array_unique($terms));
    }

    /**
     * @return list<list<string>>
     */
    private function negativeGroups(string $question): array
    {
        $tokens = preg_split('/\s+/u', $this->normalize($question), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $groups = [];

        foreach ($tokens as $index => $token) {
            if (in_array($token, ['sutsuz', 'sekersiz', 'glutensiz'], true)) {
                $group = $this->synonymGroupFor($token);
                if ($group !== []) {
                    $groups[] = $group;
                }

                continue;
            }

            $negation = in_array($token, array_map(
                fn (string $term): string => $this->normalize($term),
                self::NEGATION_TERMS
            ), true);
            if (! $negation) {
                continue;
            }

            foreach (array_slice($tokens, $index + 1, 3) as $followingToken) {
                $group = $this->synonymGroupFor($followingToken);
                if ($group !== []) {
                    $groups[] = $group;
                    break;
                }
            }
        }

        return array_values(array_unique($groups, SORT_REGULAR));
    }

    /**
     * @return list<string>
     */
    private function synonymGroupFor(string $token): array
    {
        $matchedGroups = [];
        foreach (self::SYNONYM_GROUPS as $group) {
            $normalizedGroup = array_map(fn (string $word): string => $this->normalize($word), $group);
            if (in_array($token, $normalizedGroup, true)) {
                $matchedGroups[] = $normalizedGroup;
            }
        }

        usort($matchedGroups, fn (array $left, array $right): int => count($left) <=> count($right));

        return $matchedGroups[0] ?? [];
    }

    /**
     * @param  list<list<string>>  $groups
     */
    private function descriptionConfirmsNegativeConstraints(Product $product, array $groups): bool
    {
        $description = $this->normalize(($product->description_en ?? '').' '.($product->description_ar ?? ''));
        if ($description === '') {
            return false;
        }

        foreach ($groups as $group) {
            $phrases = match ($group[0] ?? '') {
                'milk' => ['dairy free', 'lactose free', 'milk free', 'without milk', 'no milk', 'بدون حليب', 'خالي من الحليب', 'sutsuz'],
                'sugar' => ['sugar free', 'without sugar', 'no sugar', 'بدون سكر', 'sekersiz'],
                'nuts' => ['nut free', 'without nuts', 'no nuts', 'بدون مكسرات'],
                'gluten' => ['gluten free', 'without gluten', 'no gluten', 'بدون غلوتين'],
                default => [],
            };

            $confirmed = false;
            foreach ($phrases as $phrase) {
                if (str_contains(' '.$description.' ', ' '.$this->normalize($phrase).' ')) {
                    $confirmed = true;
                    break;
                }
            }

            if (! $confirmed) {
                return false;
            }
        }

        return true;
    }

    private function tokens(string $text): array
    {
        $normalized = $this->normalize($text);
        $tokens = preg_split('/\s+/u', $normalized, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(
            $tokens,
            fn (string $token): bool => mb_strlen($token) > 1 && ! in_array($token, self::STOP_WORDS, true)
        ));
    }

    private function normalize(string $text): string
    {
        $text = Str::lower($text);
        $text = strtr($text, [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ـ' => '',
            'ı' => 'i', 'ç' => 'c', 'ğ' => 'g', 'ş' => 's', 'ö' => 'o', 'ü' => 'u',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $text = preg_replace('/[\p{Mn}\x{064B}-\x{065F}\x{0670}]/u', '', $text) ?? $text;
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    private function isContextualFollowUp(string $question): bool
    {
        return $this->hasAnyTerm($question, self::CONTEXTUAL_FOLLOW_UPS);
    }

    private function isCheaperRequest(string $question): bool
    {
        return $this->hasAnyTerm($question, self::CHEAPER_TERMS);
    }

    private function hasAnyTerm(string $text, array $terms): bool
    {
        $tokens = preg_split('/\s+/u', $this->normalize($text), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $normalizedTerms = array_map(fn (string $term): string => $this->normalize($term), $terms);

        return array_intersect($tokens, $normalizedTerms) !== [];
    }

    private function budgetFromQuestion(string $question): ?float
    {
        $normalized = $this->normalize($question);
        if (preg_match(
            '/(?:under|below|up to|less than|budget|max|اقل من|تحت|ميزانيتي|بحدود|altinda|butce|en fazla)\s+([0-9]+(?:\s+[0-9]{3})?)(?:\s*(k|thousand|الف|bin))?/u',
            $normalized,
            $matches,
        ) !== 1) {
            return null;
        }

        $amount = (float) str_replace(' ', '', $matches[1]);
        $unit = $matches[2] ?? '';

        return in_array($unit, ['k', 'thousand', 'الف', 'bin'], true) ? $amount * 1000 : $amount;
    }
}
