<?php

namespace Tests\Unit\Bot;

use App\Bot\NLP\ArabiziTransliterator;
use App\Bot\NLP\Fuzzy;
use App\Bot\NLP\Normalizer;
use PHPUnit\Framework\TestCase;

class NlpTest extends TestCase
{
    public function test_normalizer_unifies_arabic_spelling(): void
    {
        $this->assertSame('اهلا وسهلا', Normalizer::normalize('أهلاً وسهلاً!!'));
        $this->assertSame('قهوه بارده', Normalizer::normalize('قهوة باردة'));
        $this->assertSame('مستشفي اسلاميه', Normalizer::normalize('مُستشفى إسلاميّة'));
        $this->assertSame('هلا', Normalizer::normalize('هلااااا'));
        $this->assertSame('اللاتيه', Normalizer::normalize('اللاتيه'), 'double letters must survive');
        $this->assertSame('0933 123', Normalizer::normalize('٠٩٣٣ ۱۲۳'));
        $this->assertSame('latte', Normalizer::normalize('  LATTE ☕ '));
        $this->assertSame('شو', Normalizer::normalize('شـــو'));
    }

    public function test_normalizer_unifies_dialect_suffixes_and_chat_abbreviations(): void
    {
        $this->assertSame('بتوصلو', Normalizer::normalize('بتوصلوا'), 'plural waw');
        $this->assertSame('عندكن', Normalizer::normalize('عندكم'));
        $this->assertSame('عندكن', Normalizer::normalize('عندكو'));
        $this->assertSame('كم بكم', Normalizer::normalize('كم بكم'), 'short words keep كم');
        $this->assertSame('شكرا', Normalizer::normalize('شكراا'), 'doubled final letter');
        $this->assertSame('thanks please ok tamam', Normalizer::normalize('thx pls okay tmm'));
        $this->assertSame('يعني اوكي', Normalizer::normalize('ya3ni اوك'));
        $this->assertSame('hi', Normalizer::normalize('hiiiii'), 'repeated Latin letters');
    }

    public function test_language_detection(): void
    {
        $this->assertSame('ar', Normalizer::language('قديش اللاتيه'));
        $this->assertSame('arabizi', Normalizer::language('shu 3ndkon'));
        $this->assertSame('en', Normalizer::language('how much is a latte'));
    }

    public function test_fuzzy_distance_is_multibyte_and_length_aware(): void
    {
        $this->assertSame(1, Fuzzy::distance('لاتيع', 'لاتيه'));
        $this->assertSame(1, Fuzzy::within('لاتيع', 'لاتيه'));
        $this->assertSame(2, Fuzzy::within('كابتشينو', 'كابوتشينوو'));
        $this->assertNull(Fuzzy::within('شاي', 'شاب'), 'no fuzzy under 4 letters');
        $this->assertNull(Fuzzy::within('موكا', 'مكسرات'));
        $this->assertSame(0, Fuzzy::allowed('كم'));
    }

    public function test_arabizi_transliteration(): void
    {
        $this->assertSame('شو عندكن', ArabiziTransliterator::transliterate('shu 3ndkon'));
        $this->assertSame('قديش القهوه', ArabiziTransliterator::transliterate('kdeish el 2ahwe'));
        $this->assertSame('بدي قهوه', ArabiziTransliterator::transliterate('bade 2ahwe'));
        $this->assertSame('ساحلاب', ArabiziTransliterator::transliterate('sa7lab'));
        $this->assertNull(ArabiziTransliterator::transliterate('قديش'));
        $this->assertSame('قديش السعر', ArabiziTransliterator::transliterate('kadesh el ser'), 'digit-free Arabizi');
        $this->assertSame('شو شاي', ArabiziTransliterator::transliterate('sho 4ai'), '4 → ش');
        $this->assertNull(ArabiziTransliterator::transliterate('my order please'), 'plain English is not transliterated');
    }
}
