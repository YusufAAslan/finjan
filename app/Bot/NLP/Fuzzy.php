<?php

namespace App\Bot\NLP;

/** Character-based (UTF-8 safe) edit distance; PHP's levenshtein() counts bytes and breaks on Arabic. */
final class Fuzzy
{
    public static function distance(string $a, string $b): int
    {
        $a = preg_split('//u', $a, -1, PREG_SPLIT_NO_EMPTY);
        $b = preg_split('//u', $b, -1, PREG_SPLIT_NO_EMPTY);
        $previous = range(0, count($b));

        foreach ($a as $i => $charA) {
            $current = [$i + 1];
            foreach ($b as $j => $charB) {
                $current[] = min($previous[$j + 1] + 1, $current[$j] + 1, $previous[$j] + ($charA !== $charB));
            }
            $previous = $current;
        }

        return end($previous);
    }

    /** Edits tolerated for a token: none under 4 letters, 1 for 4–6, 2 for 7+. */
    public static function allowed(string $token): int
    {
        $length = mb_strlen($token);

        return $length >= 7 ? 2 : ($length >= 4 ? 1 : 0);
    }

    /** Returns the distance when within tolerance, otherwise null. */
    public static function within(string $token, string $target): ?int
    {
        $allowed = min(self::allowed($token), self::allowed($target));
        if ($allowed === 0 || abs(mb_strlen($token) - mb_strlen($target)) > $allowed) {
            return null;
        }

        $distance = self::distance($token, $target);

        return $distance <= $allowed ? $distance : null;
    }
}
