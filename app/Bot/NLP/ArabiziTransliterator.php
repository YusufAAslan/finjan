<?php

namespace App\Bot\NLP;

/**
 * Turns Franco-Arabic chat text ("shu 3ndkon") into an extra Arabic-script candidate.
 * It only adds a candidate for matching; the original text is always matched too.
 */
final class ArabiziTransliterator
{
    private const WORDS = [
        'shu' => 'شو', 'sho' => 'شو', 'shou' => 'شو', 'esh' => 'ايش', 'eish' => 'ايش',
        'kdeish' => 'قديش', 'kadeish' => 'قديش', 'adesh' => 'اديش', 'adeish' => 'اديش', '2adesh' => 'اديش',
        'bade' => 'بدي', 'bde' => 'بدي', 'badde' => 'بدي', 'baddi' => 'بدي', 'badna' => 'بدنا',
        'ween' => 'وين', 'wen' => 'وين', 'wein' => 'وين', 'kif' => 'كيف', 'keef' => 'كيف',
        'fi' => 'في', 'fe' => 'في', 'ma' => 'ما', 'mo' => 'مو', 'w' => 'و', 'el' => 'ال', 'l' => 'ال',
        'hala' => 'هلا', 'halla2' => 'هلق', 'hala2' => 'هلق', 'hl2' => 'هلق',
        '3ndkon' => 'عندكن', '3andkon' => 'عندكن', '3ndkom' => 'عندكم', '3andkom' => 'عندكم',
        '2ahwe' => 'قهوه', 'ahwe' => 'قهوه', 'ahwa' => 'قهوه', '2ahwa' => 'قهوه',
        'shai' => 'شاي', 'shay' => 'شاي', 'se3r' => 'سعر', 's3r' => 'سعر',
        // digit-free spellings
        'kadesh' => 'قديش', 'kadeesh' => 'قديش', 'kdesh' => 'قديش', 'kdeesh' => 'قديش', 'adeesh' => 'اديش',
        'andkon' => 'عندكن', 'andkom' => 'عندكن', 'andak' => 'عندك', 'aandkon' => 'عندكن', 'ser' => 'سعر',
        'bel' => 'بال', 'ma3' => 'مع', 'm3' => 'مع', 'ktir' => 'كتير', 'kteer' => 'كتير', 'lyom' => 'اليوم',
        'lyoum' => 'اليوم', 'elyom' => 'اليوم', 'bukra' => 'بكرا', 'bokra' => 'بكرا', 'hal2' => 'هلق',
        'ahla' => 'اهلا', 'talabi' => 'طلبي',
    ];

    private const LETTERS = [
        'sh' => 'ش', 'ch' => 'ش', 'kh' => 'خ', 'gh' => 'غ', 'th' => 'ث', 'dh' => 'ذ', 'ou' => 'و', 'ee' => 'ي', 'oo' => 'و',
        '2' => 'ا', '3' => 'ع', '4' => 'ش', '5' => 'خ', '6' => 'ط', '7' => 'ح', '8' => 'غ', '9' => 'ق',
        'a' => 'ا', 'b' => 'ب', 'c' => 'ك', 'd' => 'د', 'e' => 'ي', 'f' => 'ف', 'g' => 'ج', 'h' => 'ه', 'i' => 'ي',
        'j' => 'ج', 'k' => 'ك', 'l' => 'ل', 'm' => 'م', 'n' => 'ن', 'o' => 'و', 'p' => 'ب', 'q' => 'ق', 'r' => 'ر',
        's' => 'س', 't' => 'ت', 'u' => 'و', 'v' => 'ف', 'w' => 'و', 'x' => 'كس', 'y' => 'ي', 'z' => 'ز',
    ];

    /**
     * Returns an Arabic-script version of normalised text, or null unless it looks like Arabizi
     * (number-letters such as 3/7/2, or a known Arabizi word) — plain English is left alone.
     */
    public static function transliterate(string $normalized): ?string
    {
        $tokens = Normalizer::tokens($normalized);
        if (Normalizer::language($normalized) !== 'arabizi' && array_intersect($tokens, array_keys(self::WORDS)) === []) {
            return null;
        }

        $words = array_map(
            fn (string $word) => self::WORDS[$word] ?? (preg_match('/[a-z]/', $word) ? strtr($word, self::LETTERS) : $word),
            $tokens,
        );

        return Normalizer::normalize(preg_replace('/(^| )(ب?ال) (?=\S)/u', '$1$2', implode(' ', $words)));
    }
}
