<?php

namespace App\Bot\NLP;

/**
 * Scores every active keyword against the message (and its Arabizi transliteration):
 * exact message > phrase > whole word > prefix > fuzzy, times the keyword weight.
 * Scores add up per intent and are boosted slightly by the intent priority.
 */
class IntentMatcher
{
    /**
     * A fuzzy hit alone stays under the default threshold; it only helps alongside other evidence.
     * Fuzzy weight is capped at 1 and only unknown words are fuzzy-matched (typos, not other known words).
     */
    private const BASE = ['exact' => 4.0, 'phrase' => 3.0, 'word' => 2.0, 'prefix' => 1.5, 'fuzzy' => 0.75];

    /** Conversational intents: when one wins only narrowly over a request, the request is answered. */
    private const SOCIAL = ['greeting', 'thanks', 'goodbye', 'confirmation', 'negation_or_cancel', 'positive_feedback', 'smalltalk'];

    /** A confident request scoring at least this share of a social intent's score takes precedence. */
    private const SOCIAL_YIELD = 0.75;

    public function __construct(private Knowledge $knowledge) {}

    public function match(string $text): IntentMatch
    {
        $normalized = Normalizer::normalize($text);
        if (! preg_match('/[\p{L}\p{N}]/u', $normalized)) {
            return new IntentMatch('empty_or_gibberish', 1.0);
        }

        $knowledge = $this->knowledge->snapshot();
        $candidates = array_filter([$normalized, ArabiziTransliterator::transliterate($normalized)]);

        $best = [];
        foreach ($candidates as $candidate) {
            $tokens = $this->knowledge->tokens($candidate);
            $content = array_values(array_filter($tokens, fn ($t) => ! isset($knowledge['stopwords'][$t])));
            $unknown = array_values(array_filter($content, fn ($t) => ! isset($knowledge['vocabulary'][$t])));
            $sequence = ' '.implode(' ', $tokens).' ';

            foreach ($knowledge['keywords'] as $i => $keyword) {
                $score = $this->score($keyword, $candidate, $sequence, $content, $unknown);
                if ($score > ($best[$i] ?? 0)) {
                    $best[$i] = $score;
                }
            }
        }

        $scores = [];
        $languages = [];
        foreach ($best as $i => $score) {
            $keyword = $knowledge['keywords'][$i];
            $scores[$keyword['intent']] = ($scores[$keyword['intent']] ?? 0) + $score;
            $languages[] = $keyword['language'];
        }

        foreach ($scores as $intent => $score) {
            $scores[$intent] = $score * (1 + ($knowledge['intents'][$intent]['priority'] ?? 0) / 100);
        }
        arsort($scores);

        $intent = (string) array_key_first($scores);
        if (in_array($intent, self::SOCIAL, true)) {
            $request = array_key_first(array_diff_key($scores, array_flip(self::SOCIAL)));
            if ($request !== null && $scores[$request] >= $scores[$intent] * self::SOCIAL_YIELD
                && config('bot.threshold') <= $scores[$request] / config('bot.full_score')) {
                $intent = $request;
            }
        }

        $confidence = $scores ? min(1.0, $scores[$intent] / config('bot.full_score')) : 0.0;

        return new IntentMatch(
            intent: $confidence >= config('bot.threshold') ? $intent : 'unknown',
            confidence: round($confidence, 3),
            arabizi: Normalizer::language($normalized) === 'arabizi' || in_array('arabizi', $languages, true),
            greeted: $intent !== 'greeting' && isset($scores['greeting']),
        );
    }

    private function score(array $keyword, string $message, string $sequence, array $content, array $unknown): float
    {
        $phrase = implode(' ', $keyword['tokens']);
        $single = count($keyword['tokens']) === 1;

        $type = match (true) {
            $keyword['type'] === 'exact' => $message === $keyword['phrase'] ? 'exact' : null,
            ! $single || $keyword['type'] === 'phrase' => str_contains($sequence, " $phrase ") ? 'phrase' : null,
            $keyword['type'] === 'prefix' => $this->prefixed($phrase, $content) ? 'prefix' : null,
            default => in_array($phrase, $content, true) ? 'word' : null,
        } ?? ($single && $this->fuzzy($phrase, $unknown) ? 'fuzzy' : null);

        $weight = $type === 'fuzzy' ? min(1.0, $keyword['weight']) : $keyword['weight'];

        return $type ? self::BASE[$type] * $weight + mb_strlen($phrase) / 100 : 0.0;
    }

    private function prefixed(string $phrase, array $content): bool
    {
        foreach ($content as $token) {
            if (mb_strlen($phrase) >= 3 && str_starts_with($token, $phrase)) {
                return true;
            }
        }

        return false;
    }

    private function fuzzy(string $phrase, array $content): bool
    {
        foreach ($content as $token) {
            if ($token !== $phrase && Fuzzy::within($token, $phrase) !== null) {
                return true;
            }
        }

        return false;
    }
}
