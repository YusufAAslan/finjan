<?php

return [
    /*
     * Minimum confidence (0–1) for an intent to be accepted; below it the bot says it
     * didn't understand. Confidence = best intent score / full_score, where one whole-word
     * keyword of weight 1.0 scores 2.0 and a phrase scores 3.0. The default 0.3 accepts a
     * single strong word but rejects a lone low-weight (≤ 0.4) ambiguous word.
     */
    'threshold' => (float) env('BOT_THRESHOLD', 0.3),
    'full_score' => 3.0,

    // Seconds the keyword/alias snapshot is cached; admin edits and bot:rebuild-cache clear it.
    'cache_ttl' => (int) env('BOT_CACHE_TTL', 600),

    'max_products' => 8,

    // Off by default. When on, stores only normalised text and a hash of the visitor.
    'log_unmatched' => (bool) env('BOT_LOG_UNMATCHED', false),

    /*
     * Café word spellings → the spelling used in product names. Applied to product names,
     * aliases, keywords and messages alike, so every product gets these variants for free.
     * Variants must be single words; the canonical side may be two words.
     */
    'synonyms' => [
        'اسبريسو' => ['اسبرسو', 'اكسبريسو', 'اكسبرسو', 'اسبيرسو'],
        'espresso' => ['expresso', 'espreso', 'expreso'],
        'كابتشينو' => ['كابوتشينو', 'كابوشينو', 'كبتشينو', 'كابتشنو', 'كابيتشينو', 'كابتشينوه'],
        'cappuccino' => ['cappucino', 'capuccino', 'cappuchino', 'capucino', 'capuchino', 'kabtshino'],
        'لاتيه' => ['لاته', 'لاتي', 'لتيه', 'لاتيي'],
        'latte' => ['lattee', 'latteh', 'lati', 'latey'],
        'موكا' => ['موكه', 'موكاا'],
        'mocha' => ['moka', 'mocca', 'mokka'],
        'شوكولا' => ['شوكولاته', 'شوكلت', 'شكلاطه', 'شوكولاتا', 'شوكلا', 'شوكولات'],
        'chocolate' => ['choco', 'chocolat', 'choclate', 'chocolate'],
        'فانيلا' => ['فانيليا', 'فانيله', 'فنيلا'],
        'vanilla' => ['vanila', 'vanillia'],
        'كراميل' => ['كرميل', 'كاراميل'],
        'caramel' => ['carmel', 'caramal'],
        'فراوله' => ['فريز', 'فراولا', 'فروله'],
        'strawberry' => ['strawberries', 'strawbery'],
        'نعناع' => ['نعنع', 'نعنا'],
        'ليمون' => ['لمون', 'ليمونه'],
        'مانجو' => ['منجا', 'مانغو', 'منقا', 'مانجا'],
        'نوتيلا' => ['نوتلا', 'نيوتيلا'],
        'nutella' => ['nutela', 'nutila'],
        'لوتس' => ['لوتيس', 'لوطس'],
        'oreo' => ['orio', 'oreos'],
        'وافل' => ['وافلز', 'وفل', 'وافله'],
        'waffle' => ['wafle', 'waffel'],
        'توست' => ['توصت', 'توستات'],
        'ايسد' => ['ايس'],
        'iced' => ['ice'],
        'ميلك شيك' => ['ميلكشيك', 'ملكشيك'],
        'سحلب' => ['سحلبيه', 'سحلاب'],
        'sahlab' => ['salep', 'sahleb', 'sa7lab'],
        'قهوه' => ['كوفي', 'قهوا'],
        'coffee' => ['cofee', 'coffe', 'kofi'],
        'شاي' => ['شاهي', 'تشاي'],
        'pistachio' => ['pistachios', 'pistacio', 'pistashio'],
        'hazelnut' => ['hazelnuts'],
        'بندق' => ['بندوق'],
        'كيندر' => ['كندر'],
        'بوينيو' => ['بوينو'],
        'عصير' => ['عصاير', 'عصيرات'],
        'juice' => ['juices'],
        'mojito' => ['mohito', 'mojitos'],
        'موهيتو' => ['موخيتو'],
        'زنجبيل' => ['جنزبيل'],
        'برتقال' => ['برتقان', 'بردقان'],
        'تفاح' => ['تفاحه'],
        'banana' => ['bananas', 'banan'],
        'موز' => ['موزه'],
        'جبن' => ['جبنه'],
        'دجاج' => ['جاج'],
        'كبير' => ['كبيره'],
        'صغير' => ['صغيره', 'زغير', 'زغيره'],
    ],

    /*
     * Items customers ask for that are NOT on the menu. The bot says "not available right now"
     * and suggests up to 3 items from the given category (slug). Edit freely.
     */
    'unavailable' => [
        'hot-coffee' => [
            'قهوه عربي', 'قهوه عربيه', 'قهوه تركي', 'قهوه تركيه', 'نسكافيه', 'نسكافه', 'نيسكافيه', 'nescafe',
            'turkish coffee', 'arabic coffee', 'هوت شوكولا', 'شوكولا سخنه', 'hot chocolate', 'قهوه بالهيل',
        ],
        'iced-coffee' => ['كولد برو', 'cold brew'],
        'tea' => ['ماتشا', 'ماتشا لاتيه', 'matcha', 'متة', 'مته', 'yerba mate'],
        'mocktails' => ['سموذي', 'سموزي', 'smoothie'],
        'waffles' => [
            'كيك', 'كيكه', 'cake', 'تشيز كيك', 'cheesecake', 'براونيز', 'براوني', 'brownie', 'كريب', 'كريبه',
            'crepe', 'بانكيك', 'pancake', 'دونات', 'donut', 'كنافه', 'حلويات عربيه', 'مافن', 'muffin',
        ],
        'toast-sandwiches' => [
            'كرواسان', 'كرواسون', 'croissant', 'مناقيش', 'منقوشه', 'فطاير', 'بيتزا', 'pizza', 'برغر', 'burger', 'شاورما',
        ],
    ],

    // Words that tell the bot which reply language the customer wants (language_switch intent).
    'language_words' => [
        'en' => ['انكليزي', 'انجليزي', 'انجلش', 'انكلش', 'انكليزيه', 'english', 'inglizi', 'englizi', 'engliz'],
        'ar' => ['عربي', 'عربيه', 'arabic', '3arabi', 'arabi', '3arabe'],
    ],
];
