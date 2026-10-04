<?php

namespace App\Bot\NLP;

/**
 * The single text normaliser for both stored data (seeder, admin, models) and live
 * messages, so the two always compare like for like.
 */
final class Normalizer
{
    private const MAP = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
        'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي', 'ی' => 'ي', 'ک' => 'ك',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    /** Chat shorthand → the word the keyword data uses. */
    private const ABBREVIATIONS = [
        'pls' => 'please', 'plz' => 'please', 'thx' => 'thanks', 'tnx' => 'thanks', 'thanx' => 'thanks',
        'okay' => 'ok', 'okey' => 'ok', 'tmm' => 'tamam', 'u' => 'you', 'ur' => 'your', 'ya3ni' => 'يعني',
        'اوك' => 'اوكي',
    ];

    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text);   // tashkeel + tatweel
        $text = strtr($text, self::MAP);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);                         // punctuation, emoji
        $text = preg_replace('/(\p{L})\1{2,}/u', '$1', $text);                          // "هلااااا" → "هلا"

        return implode(' ', array_map(self::word(...), self::tokens(trim($text))));
    }

    /**
     * Syrian spelling variants of one word: "بتسكروا" → "بتسكرو", "عندكم/عندكو" → "عندكن",
     * "شكراا" → "شكرا"; chat shorthand ("thx") → full word.
     */
    private static function word(string $word): string
    {
        if (isset(self::ABBREVIATIONS[$word])) {
            return self::ABBREVIATIONS[$word];
        }
        if (! preg_match('/^\p{Arabic}+$/u', $word) || mb_strlen($word) < 4) {
            return $word;
        }

        $word = preg_replace('/(\p{Arabic})\1$/u', '$1', $word);

        return preg_replace(['/وا$/u', '/ك[مو]$/u'], ['و', 'كن'], $word);
    }

    /** @return list<string> */
    public static function tokens(string $normalized): array
    {
        return $normalized === '' ? [] : explode(' ', $normalized);
    }

    /** ar = Arabic script; arabizi = Latin mixed with number-letters (3, 7, 2…); otherwise en. */
    public static function language(string $text): string
    {
        return match (true) {
            (bool) preg_match('/\p{Arabic}/u', $text) => 'ar',
            (bool) preg_match('/[a-z][2356789]|[2356789][a-z]/i', $text) => 'arabizi',
            default => 'en',
        };
    }
}
