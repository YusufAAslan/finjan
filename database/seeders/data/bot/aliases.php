<?php

/*
 * Extra names customers use. Products are keyed by their exact English name in
 * MenuCatalogSeeder, categories by slug; entries whose product/category is missing are skipped.
 * Official Arabic/English names are indexed automatically and need no alias.
 */

return [
    'products' => [
        'Black Tea' => ['شاي عادي', 'شاي اسود', 'شاي احمر عادي', 'black tea', 'shay', 'chai'],
        'Green Tea' => ['شاي اخضر عادي', 'green tea', 'shay a5dar'],
        'Hibiscus Tea' => ['كركدي', 'كركاديه', 'karkade', 'karkadeh', 'hibiscus'],
        'Shami Herbal Blend' => ['زهورات', 'زهوره', 'اعشاب', 'herbal tea', 'zhourat', 'zhurat'],
        'Sahlab' => ['سحلبيه', 'salep', 'sahleb', 's7lab'],
        'Cumin & Lemon' => ['كمون', 'كمون ليمون', 'cumin'],
        'Espresso' => ['اسبرسو', 'اكسبريسو', 'اكسبرسو', 'expresso', 'espreso'],
        'Americano' => ['امريكان', 'اميركانو', 'قهوه امريكيه', 'american coffee', 'amerikano', 'amrikano'],
        'Long Black' => ['لونج بلاك'],
        'Cappuccino' => ['كابوتشينو', 'كابوشينو', 'كبتشينو', 'كابتشنو', 'cappucino', 'capuccino', 'cappuchino', 'kabtshino'],
        'Latte' => ['لاته', 'لاتي', 'لتيه', 'لاتيه عادي', 'lati', 'latteh'],
        'Flat White' => ['فلات', 'flatwhite'],
        'Mocha' => ['موكه', 'mocca', 'moka'],
        'Pistachio Latte' => ['لاتيه فستق', 'لاتيه بالفستق'],
        'Caramel Latte' => ['لاتيه كراميل', 'لاتيه بالكراميل'],
        'Vanilla Latte' => ['لاتيه فانيلا', 'لاتيه بالفانيلا'],
        'Hazelnut Latte' => ['لاتيه بندق', 'لاتيه بالبندق'],
        'Affogato Italy' => ['افوجاتو', 'افوكاتو', 'affogato'],
        'V60 Coffee' => ['في ستين', 'فلتر كوفي', 'قهوه مقطره', 'pour over', 'filter coffee'],
        'Iced Americano' => ['ايس امريكانو', 'امريكانو بارد', 'امريكانو مثلج'],
        'Iced Latte' => ['ايس لاتيه', 'لاتيه بارد', 'لاتيه مثلج', 'ice latte'],
        'Iced Mocha' => ['ايس موكا', 'موكا بارده', 'موكا مثلجه'],
        'Coffee Frappé' => ['فرابيه', 'فرابي', 'فرابتشينو', 'frappe', 'frappuccino'],
        'Shaken Espresso' => ['شيكن اسبريسو'],
        'Classic Mojito' => ['موهيتو عادي', 'موهيتو ليمون'],
        'Lemon Mint' => ['ليموناضه', 'ليموناده', 'ليمون نعناع', 'lemonade', 'lemon mint', 'ليمون ونعناع', 'lemon w na3na3'],
        'Fruit Mix' => ['كوكتيل فواكه', 'fruit cocktail'],
        'Karak Tea' => ['كرك', 'karak', 'karak chai', 'شاي بالحليب', 'milk tea'],
        'Cola' => ['كوكا', 'كوكاكولا', 'بيبسي', 'pepsi', 'coke', 'coca cola'],
        'Sprite' => ['سفن اب', '7up', 'seven up'],
        'Mandarin' => ['ميرندا', 'ماندرين', 'mirinda'],
        'Ayran' => ['لبن عيران', 'ayran', 'ayran drink'],
        'Pyson' => ['بايسن'],
        'Turnip Juice (Shalgam)' => ['شلغم', 'shalgam'],
        'Fruit Juice' => ['عصير', 'juice'],
        'Tropicana' => ['عصير تروبيكانا'],
        'Energy Drink' => ['ريد بول', 'ردبول', 'red bull'],
        'Large Mineral Water' => ['مي', 'مويه', 'ماء', 'مي معدنيه', 'water', 'مي كبيره'],
        'Small Mineral Water' => ['مي', 'مويه', 'ماء', 'مي معدنيه', 'water', 'مي صغيره'],
        'Ready Protein Drink' => ['بروتين', 'protein', 'protein shake'],
        'Classic Waffle' => ['وافل عادي'],
        'Classic Cheese Toast' => ['توست جبنه', 'توست جبن', 'cheese toast'],
        'Halloumi Toast' => ['حلومي', 'halloumi'],
        'Mixed Ice Cream Cup' => ['كاسه ايس كريم', 'كاسه بوظه', 'بوظه مشكل'],
    ],

    // Group words ("hot drinks", "desserts") are listed under every category they cover.
    'categories' => [
        'tea' => ['شاي', 'شاهي', 'tea', 'مشروبات سخنه', 'مشروبات ساخنه', 'hot drinks', 'hot drink', 'شايات', 'teas', 'herbal'],
        'hot-coffee' => ['قهوه', 'قهوه سخنه', 'كوفي', 'coffee', '2ahwe', 'ahwe', 'مشروبات سخنه', 'مشروبات ساخنه', 'hot drinks', 'hot drink', 'hot coffees'],
        'iced-coffee' => ['ايسد كوفي', 'قهوه مثلجه', 'cold coffee', 'iced coffee', 'قهوه بارده', 'مشروبات بارده', 'cold drinks', 'cold drink', 'iced drinks'],
        'mocktails' => ['موهيتو', 'كوكتيل', 'كوكتيلات', 'mojito', 'cocktail', 'cocktails', 'موكتيل', 'موكتيلات', 'mocktail', 'مشروبات بارده', 'cold drinks', 'cold drink'],
        'fridge-drinks' => ['مشروبات غازيه', 'غازي', 'كازوز', 'soft drinks', 'soda', 'معلبات', 'مشروبات معلبه', 'canned drinks', 'غازيات', 'عصاير', 'juices', 'مشروبات بارده', 'cold drinks', 'cold drink'],
        'waffles' => ['وافلز', 'waffle', 'حلويات', 'تحليه', 'desserts', 'dessert', 'sweets'],
        'toast-sandwiches' => ['ساندويش', 'سندويش', 'سندويشه', 'سندويشات', 'توست', 'sandwich', 'sandwiches', 'toast', 'فطور', 'ترويقه', 'breakfast', 'اكل', 'food', 'snacks', 'سناك', 'اكل خفيف'],
        'milkshakes' => ['ميلكشيك', 'شيك', 'milkshake', 'milk shake', 'shake', 'شيكات', 'مخفوق حليب', 'ميلكشيكات'],
        'ice-cream' => ['بوظه', 'ايسكريم', 'جيلاتو', 'icecream', 'gelato', 'ايس كريم', 'بوظات', 'حلويات', 'تحليه', 'desserts', 'dessert', 'sweets'],
        'fruit-salads' => ['فروت سلاد', 'سلطه فواكه', 'fruit salad', 'فواكه', 'fruit', 'فروت', 'حلويات', 'تحليه', 'desserts', 'dessert', 'sweets'],
        'sports-drinks' => ['مشروبات رياضيه', 'سبورت درنك', 'sports drink', 'مشروبات طاقه', 'energy drinks'],
    ],
];
