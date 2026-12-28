<?php

namespace App\AI;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class MenuProductRetriever
{
    public const MAX_PRODUCTS = 12;

    private const COLD_TERMS = [
        'cold', 'chilled', 'iced', 'ice', 'frozen', 'freezing', 'refrigerated', 'refreshing',
        'بارد', 'باردة', 'باردين', 'مثلج', 'مثلجة', 'مجمد', 'مجمدة', 'ثلج', 'ثلجة',
        'مبرد', 'مبردة', 'منعش', 'منعشة', 'براد', 'البراد', 'soğuk', 'soguk', 'buzlu',
    ];

    private const HOT_TERMS = ['hot', 'warm', 'ساخن', 'ساخنة', 'دافئ', 'sıcak', 'sicak'];

    private const BEVERAGE_INTENT_TERMS = ['beverage', 'beverages', 'drink', 'drinks', 'مشروب', 'مشروبات'];

    private const BEVERAGE_PRODUCT_TERMS = [
        'beverage', 'beverages', 'drink', 'drinks', 'coffee', 'espresso', 'tea', 'juice', 'juices',
        'soda', 'mocktail', 'mocktails', 'milkshake', 'milkshakes', 'sports', 'water',
        'قهوه', 'كوفي', 'كافيه', 'شاي', 'عصير', 'عصائر', 'مشروب', 'مشروبات', 'موهيتو',
        'ميلكشيك', 'ماء', 'شراب',
    ];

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
        'شو', 'شي', 'شيء', 'طيب', 'طب', 'رشحلي', 'اقترحلي', 'ليره', 'ليرات',
        'bana', 'bir', 'bütçe', 'butce', 'daha', 'en', 'fazla', 'guzel', 'lütfen', 'lutfen',
        'mi', 'misin', 'ne', 'öner', 'oner', 'tane', 'var', 'ucuz',
        'biri', 'bu', 'o', 'başka', 'baska',
    ];

    private const SYNONYM_GROUPS = [
        ['coffee', 'espresso', 'espressos', 'qahwa', 'kahve', 'قهوة', 'قهوه', 'كوفي', 'كافيه', 'اسبرسو', 'إسبريسو'],
        ['americano', 'امريكانو', 'أمريكانو', 'آمريكانو', 'امریکانو'],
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
        self::COLD_TERMS,
        self::HOT_TERMS,
    ];

    private const CONTEXTUAL_FOLLOW_UPS = [
        'another', 'cheaper', 'it', 'one', 'same', 'similar', 'that', 'those', 'this',
        'أرخص', 'بديل', 'غيره', 'مثل', 'مثله', 'نفسه', 'واحد', 'هاد', 'هي', 'طيب', 'طب',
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
        $previousIds = collect($previousProductIds)
            ->filter(fn ($id): bool => is_int($id) && $id > 0)
            ->unique()
            ->all();
        $previousProducts = $previousIds === []
            ? collect()
            : $this->availableProducts()->whereKey($previousIds)->get();
        $pastQuestions = collect($history)
            ->filter(fn ($message): bool => is_array($message)
                && ($message['role'] ?? null) === 'user'
                && is_string($message['content'] ?? null))
            ->pluck('content')
            ->values();
        $latestPastQuestion = $pastQuestions->last();
        $startsNewTopic = $this->hasAnyTerm($question, self::TOPIC_CHANGE_TERMS);
        $usesConversationContext = ! $startsNewTopic
            && ($this->isContextualFollowUp($question) || count($this->tokens($question)) <= 1)
            && ($latestPastQuestion !== null || $previousProducts->isNotEmpty());
        $contextualFollowUp = $usesConversationContext && $previousProducts->isNotEmpty();
        $query = collect([$question])
            ->merge($usesConversationContext && $latestPastQuestion !== null ? [$latestPastQuestion] : [])
            ->implode(' ');
        $tokens = $this->tokens($query);
        $negativeGroups = $this->negativeGroups($query);
        $negativeTerms = collect($negativeGroups)->flatten()->unique()->all();
        $tokens = array_values(array_filter(
            $tokens,
            fn (string $token): bool => ! in_array($token, $negativeTerms, true)
        ));
        $wantsCold = $this->hasAnyTerm($query, self::COLD_TERMS);
        $wantsHot = $this->hasAnyTerm($query, self::HOT_TERMS);
        $wantsBeverages = $this->hasAnyTerm($query, self::BEVERAGE_INTENT_TERMS);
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
                ])))->all(),
            )));
        }

        if ($terms === []) {
            return collect();
        }

        $products = $this->candidateProducts($this->databaseSearchTerms($query, $tokens, $terms, $wantsBeverages));
        if ($negativeGroups !== []) {
            $products = $products->filter(
                fn (Product $product): bool => $this->descriptionConfirmsNegativeConstraints($product, $negativeGroups)
            )->values();
        }

        if ($products->isEmpty()) {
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
            ->filter(fn (Product $product): bool => ! $wantsCold || $this->matchesProductTerms($product, self::COLD_TERMS))
            ->filter(fn (Product $product): bool => ! $wantsHot || $this->matchesProductTerms($product, self::HOT_TERMS))
            ->filter(fn (Product $product): bool => ! $wantsBeverages || $this->isBeverageProduct($product))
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

    private function availableProducts(): Builder
    {
        return Product::query()
            ->select([
                'id', 'category_id', 'name_en', 'name_ar', 'description_en', 'description_ar',
                'price', 'stock_quantity', 'sort_order',
            ])
            ->with('category:id,name_en,name_ar,slug')
            ->active()
            ->where(fn (Builder $query) => $query
                ->whereNull('stock_quantity')
                ->orWhere('stock_quantity', '>', 0));
    }

    /**
     * @param  list<string>  $searchTerms
     * @return Collection<int, Product>
     */
    private function candidateProducts(array $searchTerms): Collection
    {
        $searchTerms = array_values(array_unique(array_filter(
            $searchTerms,
            fn (string $term): bool => mb_strlen($term) > 1,
        )));

        if ($searchTerms === []) {
            return collect();
        }

        return $this->availableProducts()
            ->where(function (Builder $query) use ($searchTerms): void {
                foreach ($searchTerms as $term) {
                    $pattern = '%'.$term.'%';
                    $query->orWhere(function (Builder $match) use ($pattern): void {
                        $match->where('name_en', 'like', $pattern)
                            ->orWhere('name_ar', 'like', $pattern)
                            ->orWhere('description_en', 'like', $pattern)
                            ->orWhere('description_ar', 'like', $pattern)
                            ->orWhereHas('category', fn (Builder $category) => $category
                                ->where('name_en', 'like', $pattern)
                                ->orWhere('name_ar', 'like', $pattern)
                                ->orWhere('slug', 'like', $pattern));
                    });
                }
            })
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @param  list<string>  $tokens
     * @param  list<string>  $terms
     * @return list<string>
     */
    private function databaseSearchTerms(string $query, array $tokens, array $terms, bool $wantsBeverages): array
    {
        $rawTokens = preg_split('/[^\p{L}\p{N}]+/u', Str::lower($query), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $searchTerms = array_merge($terms, $rawTokens);

        if ($wantsBeverages) {
            $searchTerms = array_merge($searchTerms, self::BEVERAGE_PRODUCT_TERMS);
        }

        foreach (self::SYNONYM_GROUPS as $group) {
            $normalizedGroup = array_map(fn (string $word): string => $this->normalize($word), $group);
            if (array_intersect($tokens, $normalizedGroup) !== []) {
                $searchTerms = array_merge($searchTerms, $group);
            }
        }

        foreach (array_values(array_unique($searchTerms)) as $term) {
            $normalized = $this->normalize($term);
            $searchTerms[] = $normalized;

            if (preg_match('/ه$/u', $normalized) === 1) {
                $searchTerms[] = mb_substr($normalized, 0, -1).'ة';
            }
        }

        return array_values(array_unique(array_filter(
            $searchTerms,
            fn (string $term): bool => mb_strlen($term) > 1,
        )));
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
            if ($this->tokenMatchesTerm($term, $name)) {
                $score += 6;
            }
            if ($this->tokenMatchesTerm($term, $category)) {
                $score += 5;
            }
            if ($this->tokenMatchesTerm($term, $description)) {
                $score += 2;
            }
        }

        return $score;
    }

    private function isBeverageProduct(Product $product): bool
    {
        return $this->matchesProductTerms($product, self::BEVERAGE_PRODUCT_TERMS);
    }

    private function matchesProductTerms(Product $product, array $terms): bool
    {
        $productTerms = $this->productTerms($product);
        $normalizedTerms = array_map(fn (string $term): string => $this->normalize($term), $terms);

        foreach ($normalizedTerms as $term) {
            if ($this->tokenMatchesTerm($term, $productTerms)) {
                return true;
            }
        }

        return false;
    }

    private function productTerms(Product $product): array
    {
        return $this->tokens(implode(' ', [
            $product->name_en,
            $product->name_ar,
            $product->category?->slug ?? '',
            $product->category?->name_en ?? '',
            $product->category?->name_ar ?? '',
            $product->description_en ?? '',
            $product->description_ar ?? '',
        ]));
    }

    private function tokenMatchesTerm(string $term, array $availableTerms): bool
    {
        foreach ($availableTerms as $availableTerm) {
            if ($term === $availableTerm) {
                return true;
            }

            if (mb_strlen($term) >= 4 && str_starts_with($availableTerm, $term)) {
                return true;
            }
        }

        return false;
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

            if (in_array($token, array_map(
                fn (string $term): string => $this->normalize($term),
                self::BEVERAGE_INTENT_TERMS
            ), true)) {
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
        $productTerms = $this->productTerms($product);

        foreach ($groups as $group) {
            $matches = false;
            foreach ($group as $term) {
                if ($this->tokenMatchesTerm($term, $productTerms)) {
                    $matches = true;
                    break;
                }
            }

            if (! $matches) {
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
        $words = preg_split('/\s+/u', $normalized, flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = [];

        foreach ($words as $word) {
            foreach ($this->tokenVariants($word) as $token) {
                if (mb_strlen($token) > 1 && ! in_array($token, self::STOP_WORDS, true)) {
                    $tokens[] = $token;
                }
            }
        }

        return array_values(array_unique($tokens));
    }

    /**
     * @return list<string>
     */
    private function tokenVariants(string $token): array
    {
        $current = $token;
        $changed = false;

        foreach (['و', 'ف', 'ب', 'ك', 'ل'] as $prefix) {
            if (! str_starts_with($current, $prefix) || mb_strlen($current) < 5) {
                continue;
            }

            $candidate = mb_substr($current, 1);
            if (str_starts_with($candidate, 'ال') || $this->isKnownToken($candidate)) {
                $current = $candidate;
                $changed = true;
            }
        }

        if (str_starts_with($current, 'ال') && mb_strlen($current) > 4) {
            $current = mb_substr($current, 2);
            $changed = true;
        }

        return $changed ? [$current] : [$token];
    }

    private function isKnownToken(string $token): bool
    {
        if (in_array($token, self::STOP_WORDS, true)) {
            return true;
        }

        foreach (self::SYNONYM_GROUPS as $group) {
            if (in_array($token, array_map(fn (string $word): string => $this->normalize($word), $group), true)) {
                return true;
            }
        }

        return false;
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
        $normalized = $this->normalize($question);
        $hasArabicTransition = preg_match('/(?:^|\s)(?:طيب|طب)(?:\s|$)/u', $normalized) === 1;
        $hasEnglishTransition = preg_match('/(?:^|\s)(?:what about|how about)(?:\s|$)/u', $normalized) === 1;

        return $hasArabicTransition
            || $hasEnglishTransition
            || $this->hasAnyTerm($question, self::CONTEXTUAL_FOLLOW_UPS);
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
