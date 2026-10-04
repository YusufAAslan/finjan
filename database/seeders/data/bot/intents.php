<?php

/*
 * Bot intents and keywords. Each keyword is a phrase string, or [phrase, weight] / [phrase, weight, match_type].
 * Defaults: weight 1.0; match_type "phrase" for multi-word entries, "word" for single words.
 * Ambiguous single words get a low weight (≤ 0.6) so they only count alongside other evidence.
 * Very specific words may go above 1.0 (max 3) to beat generic words in the same message.
 * A phrase may belong to one intent only, compared after normalisation (BotTest::test_seed_data_quality).
 * Replies live in lang/{ar,en}/bot.php under the intent key; see docs/local-bot.md.
 */

return [
    'greeting' => [
        'description' => 'Hello / small talk opener',
        'tool' => null,
        'priority' => 1,
        'keywords' => [
            'ar' => [
                'مرحبا', 'مرحبتين', 'مراحب', 'اهلا', 'أهلين', 'هلا', 'هلو', 'اهلا وسهلا', 'يا هلا',
                'السلام عليكم', 'سلام عليكم', 'وعليكم السلام', ['سلام', 0.6], 'صباح الخير', 'صباحو', 'صباح النور',
                'مسا الخير', 'مساء الخير', 'مسا النور', 'مساء النور', 'هاي', 'كيفك', 'كيفكن',
                'شلونك', 'كيف الحال', 'شو الاخبار', 'تحياتي', 'نهارك سعيد', 'مرحباً بكم',
                'هلا والله', 'هلا فيك', 'اهلين فيك', 'اهلين وسهلين', 'صباح الورد', 'صباح الفل', 'صباح الياسمين',
                'مسا الورد', 'مسا الفل', 'مسا الياسمين', 'سلامات', 'هالو', 'كيف حالك', 'شو اخبارك', 'شلونكن',
                'مرحبا شباب', 'هاي شباب', 'يسعد صباحك', 'يسعد مساك',
            ],
            'en' => [
                'hello', 'hi', 'hey', 'hiya', 'good morning', 'good evening', 'good afternoon', 'greetings',
                'howdy', 'how are you', 'whats up', ['yo', 0.5], 'hey there', 'hello there',
                'hii', 'heyy', 'helloo', 'hi there', 'hey guys', 'hello everyone', ['morning', 0.6], 'good day',
                'wassup', 'sup', 'hows it going',
            ],
            'arabizi' => [
                'marhaba', 'mar7aba', 'marhabtein', 'mar7abtain', 'ahlan', 'ahleen', 'ahlein', 'hala',
                'salam 3alaykom', 'assalamu alaikum', 'sabah el 5er', 'sabah el kheir', 'sba7o', 'masa el 5er',
                'masa el kheir', 'kifak', 'kifik', 'kifkon', 'shlonak', 'kif el 7al',
                'salamo', 'salamu 3alaykum', 'salam 3aleikom', 'sabaho', 'msa el 5er', 'hala wallah', 'ahla w sahla',
                'kifkom', 'shu l akhbar', 'sabah el ward',
            ],
        ],
    ],

    'thanks' => [
        'description' => 'Thank-you messages',
        'tool' => null,
        'priority' => 2,
        'keywords' => [
            'ar' => [
                'شكرا', 'مشكور', 'مشكورين', 'مشكورة', 'يسلمو', 'تسلم', 'تسلمي', 'تسلملي',
                'يعطيك العافيه', 'الله يعطيك العافيه', 'يعطيكن العافيه', 'ممنون', 'ممنونك', 'الف شكر',
                'كتر خيرك', 'كثر خيرك', 'جزاك الله خير', 'الله يخليك', 'شكرا جزيلا', 'تسلم ايدك', 'ميرسي',
                'شكراً كتير', 'يسلم تمك', 'عاشت ايدك',
                'شكرا الك', 'يسلمو ايديك', 'يسلم قلبك', 'الله يسلمك', 'تسلم ايديك', 'مرسي', 'ممنونين',
                'شكرا عالمساعده', 'الله يجزيك الخير', 'كتر خيركن', 'يعطيك الف عافيه', 'مشكورين كتير',
                'الله يعطيكن العافيه', 'يسلمو كتير',
            ],
            'en' => [
                'thanks', 'thank you', 'appreciate it', 'much appreciated', ['cheers', 0.6],
                'many thanks', 'thanks a lot', 'great thanks',
                'thank', 'thanks so much', 'thank you so much', 'ty', 'tysm', 'thanks bro', 'appreciated',
                'thanks again', 'thank you very much',
            ],
            'arabizi' => [
                'shukran', 'shokran', 'mashkour', 'mashkor', 'yislamo', 'yeslamo', 'teslam', 'tislam',
                'ya3tik el 3afye', 'ya3tik al3afye', 'ktr 5erak', 'kter khayrak', 'mamnoun', 'merci',
                'mersi', 'yslamo', 'tislamli', 'mamnoon', 'shukran kteer', 'ya3tikon el 3afye', 'mashkoorin',
            ],
        ],
    ],

    'goodbye' => [
        'description' => 'Farewells',
        'tool' => null,
        'priority' => 2,
        'keywords' => [
            'ar' => [
                'مع السلامه', 'باي', 'باي باي', 'الله معك', 'الله معكن', 'بخاطرك', 'بخاطركن', 'تصبح على خير',
                'تصبحو على خير', 'نشوفك', 'منشوفكن', 'الى اللقاء', 'وداعا', 'يلا باي', 'بشوفك بعدين',
                'سلامتك', 'لنا لقاء',
                'يلا سلام', 'بشوفكن', 'منشوفك', 'منحكي بعدين', 'بحكيكن بعدين', 'تصبحي على خير', 'ليلتك سعيده',
                'يلا مع السلامه', 'استودعكم الله', 'نلتقي', 'خلص باي', 'باي شباب',
            ],
            'en' => [
                'bye', 'goodbye', 'good bye', 'see you', 'see ya', 'good night', 'take care', ['later', 0.4],
                'cya', 'farewell', 'bye bye', 'see you soon', 'have a nice day',
                'bye now', 'talk later', 'talk to you later', 'gotta go', 'got to go', 'catch you later',
                'see you later', 'ciao', 'have a good one', 'bye guys',
            ],
            'arabizi' => [
                'ma3 el salame', 'ma3 salame', 'ma3 alsalama', 'allah ma3ak', 'allah ma3kon', 'bkhatrak',
                'b5atrak', 'tesba7 3ala 5er', 'tesba7 3ala kheir', 'yalla bye', 'bshoufak', 'mnshoufkon',
                'yalla salam', 'bshofkon', 'ma3 el salameh', 'tosba7 3ala 5er', 'b5atrkon', 'mn7ki ba3den',
            ],
        ],
    ],

    'menu' => [
        'description' => 'Asks for the menu / what is available',
        'tool' => 'get_menu',
        'priority' => 5,
        'keywords' => [
            'ar' => [
                'منيو', 'المينيو', 'منيوكن', 'القائمه', 'قائمه الطعام', 'قائمه المشروبات', 'شو عندكن',
                'شو في عندكن', 'شو بتقدمو', 'شو بتبيعو', 'شو المشروبات',
                'شو الاكل', 'المشروبات', 'الاصناف', 'اصنافكن', 'كرت المنيو', 'ابعتلي المنيو',
                'بدي المنيو', 'فرجيني المنيو', 'شو الموجود', 'شو متوفر', 'شو الاكلات', 'لائحه الطعام',
                'قائمه الاسعار', 'شو بتعملو', 'اقسام المنيو', 'انواع المشروبات', ['شو في', 0.7],
                'منيو المشروبات', 'منيو الحلويات', 'قائمه الحلويات', 'شو الخيارات', 'بدي شوف المنيو', 'وريني المنيو',
                'اعرض المنيو', 'منيو الكافيه', 'شو موجود عندكن', 'شو عندكن مشروبات', 'شو عندكن اكل', 'الليسته',
                'شو في عنا', 'شو انواع القهوه', 'شو الاصناف', 'كل الاصناف', 'منيوهات',
            ],
            'en' => [
                'menu', 'show menu', 'see the menu', 'what do you have', 'what do you serve', 'what do you sell',
                'drinks list', 'food menu', 'drink menu', 'your menu', ['options', 0.4], ['list', 0.4],
                'categories', 'whats available', 'what is on the menu', 'show me the menu', 'full menu',
                'send menu', 'menu please',
                'drinks menu', 'dessert menu', 'what can i order', 'what drinks do you have', 'what food do you have',
                'see menu', 'menu link', 'catalog', 'catalogue', 'the whole menu',
            ],
            'arabizi' => [
                'el menu', 'lmenu', 'menyu', 'minio', 'shu 3ndkon', 'sho 3ndkon', 'shu fi 3ndkon',
                'shu 3andkon', 'shu bt2admo', 'bade el menu', 'el 2a2ime', 'a2ime',
                'shu fi 3andkon', 'ba3atli el menu', 'farjini el menu', 'el menyu', 'shou 3andkon', 'sho fi 3ndkon',
                'shu 3andkom', 'shu btbi3o',
            ],
        ],
    ],

    'price_inquiry' => [
        'description' => 'Asks how much something costs',
        'tool' => 'search_products',
        'priority' => 6,
        'keywords' => [
            'ar' => [
                'قديش', 'اديش', ['كم', 0.6], 'بكم', 'بقديش', 'باديش', 'سعر', 'اسعار', ['قديش سعر', 0.5], 'شو سعر',
                'كم سعر', 'كم ثمن', 'ثمن', 'بكام', 'قديش حقه', 'قديش حقها', ['حقو', 0.5], ['حقها', 0.5],
                'شقد', 'تكلفه', 'كلفه', 'قديش بيكلف', 'بكم بتبيعو', ['غالي', 0.6], ['رخيص', 0.6],
                ['قديش صار', 0.5], 'قديش السعر', 'شو الاسعار', 'اسعاركن', 'كم حقه', 'قديش بدك',
                'قديش حق', 'كم حق', 'شو حقه', 'قديش بتبيعو', 'شو تمن', 'تمنه', 'قديش تمن', 'كم الثمن',
                'قديش بيطلع', 'قديش الحساب', 'قديش بدفع', 'كم بدفع', 'اسعار المنيو', 'قد يش', 'سعره', 'سعرها',
                'قديش بيكون', 'غالي ولا رخيص',
            ],
            'en' => [
                'price', 'prices', 'how much', 'cost', 'costs', 'how much is', 'how much does', 'pricing',
                'price list', ['expensive', 0.6], ['cheap', 0.6], 'what does it cost',
                'how much for', ['charge', 0.4], 'whats the price', 'price of',
                'how much does it cost', 'how much are', 'price for', 'what is the price', 'whats the cost',
                'cost of', 'how expensive', 'price please', 'the price',
            ],
            'arabizi' => [
                'kdeish', 'kadeish', 'adeish', 'adesh', '2adeish', '2adesh', 'kam', 'bkam', 'b2adesh',
                'se3r', 's3r', 'as3ar', 'kdeish se3r', 'shu se3r', 'adesh 7a2o',
                'b2adeish', '2deish', 'addesh', 'se3ro', 'as3arkon', 'shu el as3ar', 'kam se3r',
            ],
        ],
    ],

    'product_search' => [
        'description' => 'Looks for / wants a specific item',
        'tool' => 'search_products',
        'priority' => 5,
        'keywords' => [
            'ar' => [
                ['عندكن', 0.6], ['بدي', 0.4], 'بدي اطلب', 'بدي جرب',
                ['اطلب', 0.6], 'ابغى', 'اريد', 'متوفر', 'متوفره', 'موجود', 'موجوده',
                'منتج', 'منتجات', 'بتعملو',
                'بدي اشرب', 'بدي اكل', 'عطيني', 'جبلي', ['معكن', 0.5],
                'بدي واحد', 'بدي كاسه', 'بدي فنجان', 'جيبلي', 'اعطيني', 'عطوني', ['بدنا', 0.4], ['في عندكن', 0.5],
                'ممكن واحد', 'بدي اخد', 'متوفر عندكن', 'بدي جرب شي', 'جيبولي', 'بدي كوب', 'لو سمحت واحد',
                'واحد لو سمحت', 'بتبيعو', 'بتعملوا شي',
            ],
            'en' => [
                ['do you have', 0.5], 'do you serve', 'i want', 'would like', 'can i get', 'can i have', ['i need', 0.5],
                'available', 'in stock', 'looking for',
                'do you sell', ['order', 0.5],
                'give me', 'id like',
                "i'd like", "i'll have", "i'll take", 'get me', 'a cup of', 'do you make', 'have you got', 'got any',
                'is there any', 'one please',
            ],
            'arabizi' => [
                ['3ndkon', 0.6], ['3andkon', 0.6], ['3ndkom', 0.6], ['bade', 0.4], ['bde', 0.4], 'bade otlob',
                'mawjood', 'mawjoud', 'mtwafer', 'bt3mlo',
                ['bdi', 0.4], ['baddi', 0.4], 'jibli', '3tini', '3teene', 'bade jarreb', 'bade wa7ad',
            ],
        ],
    ],

    'recommendation' => [
        'description' => 'Asks what to try / best sellers',
        'tool' => 'recommend_products',
        'priority' => 6,
        'keywords' => [
            'ar' => [
                'اقترح', 'اقترحلي', 'شو بتنصحني', 'شو بتنصحوني', 'شو الطيب', 'شي طيب', 'شو احسن شي',
                'بدي شي بارد', 'بدي شي سخن', 'بدي شي حلو', 'شي ساقع', 'بتنصحني', 'نصيحتك', 'انصحني', 'شو اطيب',
                'اطيب شي', 'احسن شي', 'شو الافضل', 'الاكثر طلبا', 'الاكتر مبيعا', 'بينطلب', 'شو المميز',
                'شو جديدكن', 'شو الجديد', 'محتار شو اطلب', 'مو عارف شو اطلب', 'ساعدني اختار',
                'اختارلي', 'على ذوقك', 'فاجئني', 'اشهر شي',
                'شو بتقترحو',
            ],
            'en' => [
                'recommend', 'recommendation', 'suggest', 'what do you suggest', 'whats good', 'best seller',
                'bestseller', 'most popular', ['popular', 0.6], 'your favorite', 'your favourite', 'what should i get',
                'what should i order', 'what should i try', 'signature drink', 'surprise',
                'something cold', 'something hot', 'something sweet', 'must try', 'best drink',
            ],
            'arabizi' => [
                'sho btnsa7ni', 'shu btnsa7ni', 'btnsa7ni', 'shu atyab shi', 'shu a6yab', '2tra7li', 'nasse7ni',
            ],
        ],
    ],

    'product_details' => [
        'description' => 'Ingredients, calories, caffeine, sizes of an item (from product descriptions)',
        'tool' => 'search_products',
        'priority' => 7,
        'keywords' => [
            'ar' => [
                'مكونات', 'شو مكونات', 'شو فيه', 'شو فيها', 'شو بيحتوي', 'محتويات', 'مكوناته',
                'سعرات', 'سعره حراريه', 'حراريه', 'كالوري', 'كافيين', 'فيه كافيين', 'حجم',
                'الاحجام', 'احجام', 'شو الاحجام', 'حجم صغير', 'حجم وسط', 'كبير ولا صغير', 'وصف', 'شو هو',
                'كيف بتعملوه', 'طريقه التحضير', 'سخن ولا بارد', 'بيجي سخن',
                'كاسه كبيره', 'تفاصيل', 'مصنوع من', ['كبير', 0.4], ['صغير', 0.4],
            ],
            'en' => [
                'ingredients', 'whats in', "what's in", 'what is in', 'contains', 'calories', 'calorie', 'caffeine',
                'sugar content', 'size', 'what sizes', 'large size', 'small size', ['medium', 0.6], 'how big',
                'description', 'describe', 'made of', 'made with', 'how is it made', 'details', 'is it sweet',
                'hot or cold', ['large', 0.4], ['small', 0.4],
            ],
            'arabizi' => [
                'mkawenat', 'mokawenat', '7ajm', 'kalori', 'kafein', 'shu fiya', 'shu fi', 'ade7 kbir',
            ],
        ],
    ],

    'loyalty_points' => [
        'description' => 'Asks about own loyalty points balance',
        'tool' => 'get_loyalty_points',
        'priority' => 7,
        'keywords' => [
            'ar' => [
                'نقاطي', 'نقاط', 'نقطه', 'نقط', 'رصيدي', 'رصيد', 'رصيد النقاط', 'كم نقطه عندي', 'قديش نقاطي',
                'شو رصيدي', 'بطاقتي', ['عضو', 0.6], 'جمعت نقاط', 'بدي اعرف نقاطي', 'النقاط تبعي', 'نقاطي كم',
                'كم نقاطي', 'عدد النقاط', 'نقاط الولاء',
                'رصيد نقاطي', 'كم نقطه معي', 'قديش معي نقاط', 'معي نقاط', 'عندي نقاط', 'قديش جمعت', 'كم جمعت',
                'رصيد البطاقه', 'نقاط حسابي', 'شو صار رصيدي', 'شوفلي نقاطي', 'نقاطي صارو',
                'كم صار رصيدي', 'رصيدي كم', 'نقاطي لهلق', 'شو نقاطي', 'بدي شوف نقاطي', 'قديش رصيدي',
            ],
            'en' => [
                'points', 'my points', 'loyalty points', 'balance', 'my balance', 'point balance',
                'how many points', 'reward points', 'check points', 'points balance',
                'check my points', 'points left', 'remaining points', 'current points', 'points total',
                'my reward points', 'points i have', 'points in my account', 'show my points',
            ],
            'arabizi' => [
                'n2ate', 'n2ati', 'no2at', 'nu2at', 'n2at', 'ni2ati', 'rasidi', 'raside',
                'kam n2ta', 'kdeish n2ati', 'adesh n2ati',
                'no2ati', 'n2ati kam', 'rasidi kam', 'adesh ma3i n2at', 'kam n2ta ma3i',
            ],
        ],
    ],

    'loyalty_info' => [
        'description' => 'How the membership / points programme works (static info + link)',
        'tool' => null,
        'priority' => 8,
        'keywords' => [
            'ar' => [
                'برنامج الولاء', 'الولاء', 'العضويه', 'بطاقه العضويه', 'كرت العضويه', 'نادي العضويه', 'برنامج النقاط',
                'نظام النقاط', 'جمع نقاط', 'تجميع النقاط', 'اكسب نقاط', 'كسب النقاط', 'استبدل نقاطي', 'استبدال النقاط',
                'تبديل النقاط', 'بدل نقاطي', 'صرف النقاط', 'اصرف نقاطي', 'فايده النقاط', 'فايده العضويه',
                'مزايا العضويه', 'بصير عضو', 'كيف صير عضو', 'اشتراك بالعضويه', 'تسجيل عضويه', 'بكل طلب',
                'على كل طلب', 'سجل بالعضويه', ['بتنحسب', 0.6], ['بتنجمع', 0.6], ['استبدل', 0.6], 'شو بستفيد من النقاط',
            ],
            'en' => [
                'loyalty', 'loyalty program', 'loyalty card', 'membership', 'member card', 'membership card',
                'rewards program', 'how do points work', 'earn points', 'earning points', 'redeem', 'how to redeem',
                'redeem my', 'redeem points', 'use my points', 'points system', 'join membership', 'become a member',
                'sign up for membership', 'membership benefits', 'member benefits', 'points per order', 'perks',
            ],
            'arabizi' => [
                '3odwiye', '3adwiye', 'kif bjma3 n2at', 'kif bestbdel n2ati', 'barnamaj el wala2', 'esta5dem n2ati',
            ],
        ],
    ],

    'account_help' => [
        'description' => 'Login, password, registration and account changes',
        'tool' => null,
        'priority' => 7,
        'keywords' => [
            'ar' => [
                ['نسيت', 0.8], 'كلمه السر', 'كلمه المرور', 'نسيت الباسوورد', ['باسوورد', 0.6], 'تسجيل الدخول',
                'سجل دخول', 'تسجيل دخول', 'ما عم يفتح الحساب', ['حسابي', 0.8], 'حساب جديد', 'اعمل حساب',
                'انشاء حساب', 'فتح حساب', 'كيف سجل', ['التسجيل', 0.6], 'غير رقم', 'تغيير الرقم', 'تعديل الحساب',
                'تعديل بياناتي', 'غير ايميلي', 'كود التحقق', 'رمز التحقق',
                'تفعيل الحساب', 'حذف حسابي', 'ما وصلني الكود', 'تغيير كلمه السر',
            ],
            'en' => [
                'forgot password', 'forgot my pass', 'reset password', 'reset my password', 'password reset',
                'change password', ['password', 0.8], 'cant log in', "can't login", 'login problem', ['login', 0.8],
                'log in', 'sign in', 'sign up', 'create account', 'new account', 'register',
                'registration', ['account', 0.6], ['create', 0.6], 'my account', 'verification code', 'otp',
                'delete my account', 'change my number', ['not working', 0.6],
            ],
            'arabizi' => [
                ['nsit', 0.8], ['nseet', 0.8], ['pass', 0.5], '7sabi', '7isabi', 'sajel dkhool', 'kelmet el ser',
            ],
        ],
    ],

    'business_hours' => [
        'description' => 'Opening hours',
        'tool' => 'get_business_information',
        'priority' => 6,
        'keywords' => [
            'ar' => [
                'الدوام', 'اوقات الدوام', 'ساعات الدوام', 'اوقات العمل', 'ساعات العمل', ['مواعيد', 0.6], 'ايمت بتفتحو',
                'ايمتى بتفتحو', 'امتى بتفتحو', 'متى تفتحون', 'ايمت بتسكرو', 'ايمتى بتسكرو', 'امتى بتسكرو',
                'متى تغلقون', 'لايمت فاتحين', 'لايمتى فاتحين', 'فاتحين', ['مفتوح', 0.7], 'مسكرين', ['مسكر', 0.7],
                'بتفتحو', 'بتسكرو', 'شو الدوام', 'الساعه كم بتفتحو', 'فاتحين هلق',
                'اوقات الفتح', 'دوامكن', 'متى تفتحو',
                'لاي ساعه', 'اي ساعه', 'الساعه كم', 'بتضلو فاتحين', 'مفتوحين', 'فاتح', 'بتفتح', 'بتسكر', 'دوام اليوم',
                'لوين فاتحين', 'ايمت بتسكرو الليله', 'شو مواعيدكن', 'ساعات الفتح', 'وقت الاغلاق', 'وقت الفتح',
            ],
            'en' => [
                'hours', 'opening hours', 'working hours', ['open', 0.7], 'opening', 'closing', 'closing time',
                'when do you open', 'when do you close', 'are you open', 'open now', 'open today', 'schedule',
                'timings', ['what time', 0.7], 'business hours', 'until when', 'opening time',
                'open till', 'open until', 'do you close', ['close', 0.6], 'closing hours', 'hours today',
                'still open', 'when are you open', 'open late',
            ],
            'arabizi' => [
                'dawam', 'el dawam', 'emta btefta7o', 'imta btfta7o', 'emta btsakro', 'imta btsakro', 'fat7in',
                'fat7een', 'msakrin', 'sa3at el dawam', 'aw2at el dawam',
                'bt2felo', 'bt2fol', 'btsakkro', 'fat7in hala2', 'dawamkon', 'sa3a kam',
            ],
        ],
    ],

    'special_hours' => [
        'description' => 'Holiday / Ramadan / Friday hours',
        'tool' => null,
        'priority' => 8,
        'keywords' => [
            'ar' => [
                ['عيد', 1.5], ['رمضان', 1.5], ['جمعه', 1.2], 'يوم الجمعه', ['سبت', 0.8], ['احد', 0.6], ['عطله', 1.2],
                ['عطل', 1.2], 'عطله رسميه', ['رسميه', 0.6], ['اعياد', 1.5], 'راس السنه', 'ايام العيد', 'دوام رمضان',
                'دوام العيد', 'الويكند', 'نهايه الاسبوع', 'السحور', 'الافطار', 'بعد الافطار', 'عطلتكن', 'ايام العطل',
                'الاضحى', 'الفطر', 'الميلاد المجيد', 'ليله العيد',
            ],
            'en' => [
                ['eid', 1.5], ['ramadan', 1.5], ['friday', 1.2], ['saturday', 0.8], ['sunday', 0.8], ['holiday', 1.5],
                'public holiday', 'christmas', 'new year', 'weekend', 'special hours', 'iftar', 'suhoor',
                ['open on', 0.8], 'during ramadan', 'on holidays',
            ],
            'arabizi' => [
                '3eid', 'ramadan hours', 'bel 3id', 'yom el jom3a', 'jom3a', '3otle',
            ],
        ],
    ],

    'address_location' => [
        'description' => 'Where the café is',
        'tool' => 'get_business_information',
        'priority' => 6,
        'keywords' => [
            'ar' => [
                ['وين', 0.7], 'وينكن', 'وين محلكن', 'وين المحل', 'العنوان', 'عنوانكن', ['الموقع', 0.7],
                'موقعكن', 'لوكيشن', 'الخريطه', 'كيف بوصل', 'كيف اوصل', 'كيف اجي', 'كيف بجي لعندكن',
                'شلون اجيكم', 'وين موجودين', 'باي منطقه', 'فرعكن', 'الفروع', ['فرع', 0.6], 'اقرب فرع',
                'مكانكن', ['المكان', 0.6], 'عنوان المحل', 'دلني', 'وين الكافيه', 'وين القهوه', 'اين تقعون',
                'وين مكانكن', 'ابعتلي الموقع', 'ابعتلي اللوكيشن', 'لوكيشنكن', 'شاركني الموقع', 'جوجل ماب', 'غوغل ماب',
                'وين بالضبط', 'باي شارع', 'اي شارع', ['شارع', 0.6], 'جنب شو', 'قديش بعيد', 'وصل لعندكن', 'وين محلكم بالزبط',
            ],
            'en' => [
                ['where', 0.7], 'where are you', 'location', 'address', 'your address', 'directions',
                'how to get there', 'how do i get', ['map', 0.7], 'google maps', 'find you', ['branch', 0.6],
                'branches', 'nearest branch', 'located', 'where is the cafe', 'where is the shop',
                'your location', 'map link', 'where to find you', 'how to reach you', 'what area', 'which street',
                'pin location',
            ],
            'arabizi' => [
                'ween', 'wenkon', 'weenkon', 'el 3enwan', '3enwan', '3inwan', 'lokeshen', 'kif bwsal',
                'kef bwsal', 'kif bousal', 'wen el ma7al', 'ween el ma7al', 'wen mawjoudin',
                ['wen', 0.6], 'ma7alkon', 'mahalkon', 'wen el cafe',
            ],
        ],
    ],

    'phone_contact' => [
        'description' => 'Phone / WhatsApp contact number',
        'tool' => 'get_business_information',
        'priority' => 6,
        'keywords' => [
            'ar' => [
                ['رقم', 0.6], 'رقمكن', 'رقم التلفون', 'رقم الهاتف', 'رقم الموبايل', 'التلفون', 'هاتف',
                'موبايل', 'جوال', ['اتصل', 0.7], 'بدي اتصل', 'كيف اتصل فيكن', 'كيف تواصل', 'تواصل', ['واتساب', 0.4],
                ['واتس', 0.4], ['وتس', 0.4], 'رقم الواتس', 'اتصال', 'ارقامكن', 'تلفونكن', 'بدي رقمكن', 'رقم المحل',
                'كيف اتواصل معكن', 'رقم التواصل',
                'رقم تلفونكن', 'رقم الواتساب', 'واتسابكن', 'رقم واتس', 'اتصل فيكن', 'رقم للتواصل', 'رقم جوالكن',
                'شو رقمكن', 'وسائل التواصل', 'انستغرام', 'فيسبوك', 'صفحتكن',
            ],
            'en' => [
                'phone', 'phone number', ['number', 0.5], ['contact', 0.8], 'contact number', ['call', 0.6],
                'call you', ['whatsapp', 0.4], 'telephone', 'mobile', 'how to contact', 'reach you', 'contact info',
                'contact details', 'your number',
                'your phone', 'your whatsapp', 'whatsapp number', 'number to call', 'instagram', 'facebook',
                'social media', 'contact you',
            ],
            'arabizi' => [
                'ra2m', 'ra2mkon', 'rakam', 'telefon', 'talafon', 'tilifon', ['wats', 0.4], ['watsap', 0.4], ['wtsp', 0.4],
                'bde ra2mkon', 'tawasol', 'etsal',
                'ra2m el whatsapp', 'ra2m telefonkon', 'kif etsel fikon',
            ],
        ],
    ],

    'human_support' => [
        'description' => 'Wants to talk to a person',
        'tool' => 'get_business_information',
        'priority' => 7,
        'keywords' => [
            'ar' => [
                'موظف', 'بدي موظف', 'بدي احكي مع موظف', 'احكي مع حدا', 'بدي احكي مع حدا', 'بدي حدا يساعدني',
                ['مساعده', 0.6], ['ساعدني', 0.6], 'بدي مساعده', ['دعم', 0.7], 'الدعم الفني', 'خدمه العملاء', 'خدمه الزبائن',
                'انسان', 'شخص حقيقي', 'بشري', 'مدير', 'الاداره', 'مسؤول', 'بدي كلم حدا', 'كلمني',
                'اتصلو فيني', 'حدا من الفريق', 'مو بوت', 'موظف حقيقي', 'بدي المدير',
                'اتكلم مع حدا', 'بدي اتكلم', 'مين بيرد',
                'الموظفين', 'حولني', 'حولني لموظف', 'يتصل فيني', 'حدا يتصل', 'اتصل فيني', 'رنولي', 'تواصلو معي',
                'حدا يرد علي', 'بدي حدا يرد', 'بدي انسان', 'بدي شخص', 'المسؤولين',
            ],
            'en' => [
                'human', 'agent', 'real person', 'talk to someone', 'speak to someone', 'staff', 'employee',
                'manager', 'support', 'customer service', ['help', 0.4], ['help me', 0.6], 'representative', 'operator',
                'live chat', 'talk to a human', 'not a bot',
                'connect me', 'transfer me', 'talk to staff', 'call me', 'call me back', 'contact me', 'someone call me',
                'real human', 'live agent', 'customer support', 'help desk',
            ],
            'arabizi' => [
                'mwazaf', 'mowazaf', 'bde a7ki m3 7ada', 'a7ki m3 7ada', ['7ada', 0.4], 'msa3de', 'sa3edni',
                'mudir', 'modir', 'bade mwazaf',
                'mwazzaf', 'bade 7ada', 'sha5s 7a2i2i', 'el idara',
            ],
        ],
    ],

    'complaint' => [
        'description' => 'Complaint or bad experience',
        'tool' => 'get_business_information',
        'priority' => 8,
        'keywords' => [
            'ar' => [
                'شكوى', 'بدي اشتكي', 'اشتكي', ['مشكله', 0.7], 'في مشكله', 'زعلان', 'مو مبسوط', 'مش راضي',
                'مو راضي', 'سيء', 'سيئ', 'خدمه سيئه', 'الطلب غلط', 'طلبي غلط', ['غلط', 0.6], 'تاخير',
                'تأخر', 'تاخرتو', 'مو طيب', 'مو زاكي', 'مقرف', 'وسخ', 'اسوأ', 'ما عجبني', 'ما عجبتني',
                'بدي استرجع', 'استرجاع', 'تعامل سيء', 'الطعم سيء', 'كانت بارده', 'كان بارد', 'وصلت بارده',
                'اتاخر', 'تاخر الطلب',
                'سيئه', 'طلب غلط', 'قليل ذوق', 'قله ذوق', 'وقح', 'معامله سيئه', 'زفت', 'نسيتو', 'مو نضيف',
                'مو نظيف', 'محروق', 'مر كتير', 'بايخ', 'انتظرت كتير', 'استنيت كتير', 'ما حدا رد', 'شكاوي',
                'الكاسه وسخه', 'طعمها مو طيب', 'خربتو', 'متاخر',
            ],
            'en' => [
                'complaint', 'complain', 'i want to complain', ['problem', 0.7], ['issue', 0.6], 'bad service',
                'terrible', 'awful', 'disappointed', 'not happy', 'unhappy', 'wrong order', 'rude', 'dirty',
                ['late', 0.5], 'delay', 'refund', 'worst', 'horrible', 'disgusting',
                'was cold', ['bad', 0.6], 'not good', 'poor service', 'tasted bad', 'waited too long', 'unacceptable',
                'disappointing', 'mistake',
            ],
            'arabizi' => [
                'shakwa', 'ashteki', 'bade ashteki', 'mushkle', 'moshkle', 'za3lan', 'mo mabsoot', 'ghalat',
                'ta2kheer', 'ta25eer', 'mo zaki',
                ['se2a', 0.8], 'sayye2', 'kanet barde', 'el 5edme se2a',
            ],
        ],
    ],

    'order_status' => [
        'description' => 'Where is my order / booking (routed to staff contact)',
        'tool' => 'get_business_information',
        'priority' => 8,
        'keywords' => [
            'ar' => [
                ['طلبي', 0.7], 'صار طلبي', 'وين صار', 'ما وصل', 'ما وصلني', 'متى بيوصل', 'ايمت بيوصل', 'امتى بيوصل',
                'لسا ما اجا', 'تتبع الطلب', 'حاله الطلب', 'حاله طلبي', 'رقم الطلب', 'طلبي جاهز', 'جاهز الطلب',
                'وصل الطلب', 'لوين وصل', 'وين الطلب', 'وين الاوردر', 'شو صار بالطلب', 'قديش بدو الطلب',
                'الطلب ما وصل', 'طولتو بالطلب', 'وين حجزي',
            ],
            'en' => [
                'my order', 'order status', 'track order', 'track my order', 'where is my', 'order update', 'still waiting',
                'hasnt arrived', 'not arrived', 'when will it arrive', 'eta', 'order ready', 'how long for my order',
                'waiting for my order', 'my booking',
            ],
            'arabizi' => [
                ['talabi', 0.7], 'wen sar talabi', 'shu sar b talabi', 'ma wasal', 'ma wesel', 'el talab',
            ],
        ],
    ],

    'order_how' => [
        'description' => 'How to order (in store; no online ordering)',
        'tool' => null,
        'priority' => 7,
        'keywords' => [
            'ar' => [
                'كيف اطلب', 'كيف بطلب', 'بقدر اطلب', 'فيني اطلب', 'طريقه الطلب', 'اطلب اونلاين', 'طلب اونلاين',
                'اونلاين', 'بعمل طلب', 'اعمل طلب', 'طلب من الموقع', 'من التطبيق', 'التطبيق', 'تطبيق',
                'ابليكيشن', 'استلام من المحل', 'بيك اب', 'اطلب من البيت', 'الطلب عالموقع', 'الطلب اونلاين',
                'كيف الطلب', 'طريقه الشراء', 'كيف بشتري', 'اطلب مسبقا', 'احجز طلب',
            ],
            'en' => [
                'how to order', 'how do i order', 'how do you order', 'place an order', 'can i order', 'ordering',
                'order online', 'online order', 'online ordering', ['app', 0.8], 'your app', 'mobile app',
                'website order', 'pick up', 'pickup', 'click and collect', 'order ahead', 'pre order',
            ],
            'arabizi' => [
                'kif otlob', 'kif btotlob', 'kif a3mel talab', 'online', 'talab online', 'bt2dar otlob',
            ],
        ],
    ],

    'reservation' => [
        'description' => 'Table booking',
        'tool' => null,
        'priority' => 7,
        'keywords' => [
            'ar' => [
                'حجز', 'احجز', 'بدي احجز', 'حجز طاوله', 'احجز طاوله', 'حجوزات', 'حجزلي', 'احجزلي', 'حجز مسبق',
                'بتحجزو', 'بتاخدو حجز', 'في حجز', 'حجز لشخصين', 'حجز لعيله', 'طاوله لاربعه', 'طاوله فاضيه',
                'في طاولات', 'طاولات فاضيه', 'محجوز', 'الغي الحجز', 'تاكيد الحجز', 'حجز لبكرا', ['طاوله', 0.6],
                'بدي طاوله', 'امكانيه حجز', 'نحجز', 'منحجز',
            ],
            'en' => [
                'reservation', 'reserve', 'book a table', 'booking', 'table for', 'make a reservation', ['book', 0.8],
                'bookings', 'table booking', 'do you take reservations', 'walk in', 'free table', 'available tables',
                'reservations', 'for tonight',
            ],
            'arabizi' => [
                'e7joz', 'a7joz', '7ajz', '7ejz', ['tawle', 0.6], 'bade 7ajz', 'fi 7ajz',
            ],
        ],
    ],

    'facilities' => [
        'description' => 'Wi-Fi, parking, seating, smoking, kids… (from config)',
        'tool' => null,
        'priority' => 6,
        'keywords' => [
            'ar' => [
                'واي فاي', 'وايفاي', ['نت', 0.6], 'انترنت', 'كلمه سر الواي فاي', 'شاحن',
                'شواحن', 'فيش', ['كهربا', 0.6], 'تكييف', 'مكيف', 'موقف', 'موقف سيارات', 'باركينغ',
                ['سيارات', 0.6], 'جلسه برا', 'جلسات خارجيه', ['برا', 0.4],
                'جلسات عائليه', 'عائلات', ['اطفال', 0.6], 'كراسي اطفال',
                'تدخين', 'دخان', 'اركيله', 'نرجيله', 'شيشه', 'حمام', 'تواليت', 'كرسي متحرك', 'حيوانات',
            ],
            'en' => [
                'wifi', 'wi fi', 'internet', 'wifi password', 'charger', 'charging', 'power outlet',
                ['plug', 0.6], 'air conditioning', 'parking', 'outdoor seating',
                'smoking', 'smoking area', 'shisha', 'hookah', ['kids', 0.6], 'kids area',
                'high chair', 'toilet', 'restroom', 'bathroom', 'wheelchair', 'pets',
            ],
            'arabizi' => [
                'el net', 'wifi pass', 'arkile', 'argile', 'jalse barra',
            ],
        ],
    ],

    'dietary_allergy' => [
        'description' => 'Allergies / diets — always routed to staff with a disclaimer',
        'tool' => 'get_business_information',
        'priority' => 9,
        'keywords' => [
            'ar' => [
                'حساسيه', 'عندي حساسيه', 'تحسس', 'مكسرات', 'غلوتين', 'جلوتين', 'خالي من الغلوتين', ['قمح', 0.6],
                'لاكتوز', 'خالي من اللاكتوز', 'حليب نباتي', 'حليب لوز', 'حليب شوفان', 'حليب صويا', ['نباتي', 0.8],
                'فيغن', 'سكري', 'بدون سكر', 'خالي من السكر', 'دايت', 'كيتو', 'حلال', ['بيض', 0.8], 'فيه بيض',
                'الحساسيه', 'بدون حليب', 'حامل',
            ],
            'en' => [
                'allergy', 'allergic', 'allergies', 'nut allergy', 'nuts', 'peanut', 'gluten', 'gluten free',
                'celiac', 'lactose', 'lactose free', 'dairy free', ['dairy', 0.8], 'vegan', 'vegetarian', 'plant based',
                'oat milk', 'almond milk', 'sugar free', 'no sugar', 'diabetic', 'diabetes', 'halal', 'keto',
                ['eggs', 0.8], 'intolerant', 'intolerance',
            ],
            'arabizi' => [
                '7asasiye', '7assasiyye', 'nabati', 'sukkari', 'sokkari',
            ],
        ],
    ],

    'catering_events' => [
        'description' => 'Parties, events and large orders',
        'tool' => null,
        'priority' => 7,
        'keywords' => [
            'ar' => [
                'طلبيه كبيره', 'طلبيات كبيره', 'طلبيه', 'طلبيات', 'حفله', 'حفلات', 'مناسبه', 'مناسبات', 'عيد ميلاد',
                'ضيافه', 'تقديمات', 'كاترينغ', 'كيترينغ', 'بوفيه', 'اجتماع', 'اجتماعات', ['شركه', 0.6], 'شركات',
                'عرس', 'اعراس', 'خطبه', 'عزيمه', 'عزايم', 'طلب جماعي', 'عدد كبير', 'تخرج', 'حفله تخرج', 'مؤتمر',
                'قهوه للمكتب', 'لمجموعه كبيره',
            ],
            'en' => [
                'catering', 'cater', 'event', 'events', 'party', 'parties', 'party order', 'birthday', 'wedding',
                'corporate', 'corporate event', ['meeting', 0.8], 'office order', 'bulk order', 'large order', 'big order',
                'group order', 'conference', 'engagement', 'graduation', 'gathering',
            ],
            'arabizi' => [
                '7afle', '7afleh', 'munasabe', '3id milad', 'talabiye kbire',
            ],
        ],
    ],

    'about_cafe' => [
        'description' => 'About the café (from config)',
        'tool' => null,
        'priority' => 5,
        'keywords' => [
            'ar' => [
                'مين انتم', 'عرفونا عليكن', 'عرفني عليكن', 'قصه فنجان', 'قصتكن', 'شو قصتكن', 'عن فنجان', 'عن الكافيه',
                'عن المحل', 'احكيلي عن', 'معلومات عن المحل', 'نبذه', 'نبذه عنكن', 'من امتى', 'من وقتيش', 'تاريخ المحل',
                'مين صاحب', ['صاحب', 0.8], 'صاحب المحل', 'مالك المحل', 'اصحاب المحل', 'فكره المحل', 'شو يعني فنجان',
                'ليش اسمكن فنجان', 'افتتاح', 'تاسس', 'سنه التاسيس', 'مين ورا المحل',
            ],
            'en' => [
                ['about', 0.6], 'about you', 'about the cafe', 'about finjan', 'your story', 'who are you guys', 'who owns',
                'owner', 'founded', 'since when', 'history', ['tell me about', 0.6], 'what is finjan', 'who is behind',
                'concept',
            ],
            'arabizi' => [
                'min ento', 'min entu', '2esset finjan', 'shu 2estkon', 'meen sa7eb el ma7al',
            ],
        ],
    ],

    'bot_identity' => [
        'description' => 'Who / what the bot is',
        'tool' => null,
        'priority' => 6,
        'keywords' => [
            'ar' => [
                'انت بوت', 'روبوت', ['بوت', 0.8], ['مين', 0.5], 'مين انت', 'مين حضرتك', 'مين معي', 'مع مين عم احكي', 'مين عم يرد',
                'انت انسان', 'انسان ولا بوت', 'انت حقيقي', 'شخص ولا بوت', 'ذكاء اصطناعي', 'مساعد الي', 'شات بوت',
                'اسمك', 'شو انت', 'انت شو', 'برنامج ولا انسان', 'مين برمجك', 'انت الي',
            ],
            'en' => [
                'are you a bot', ['bot', 0.8], 'robot', 'chatbot', ['ai', 0.6], 'are you human', 'are you a human',
                'are you real', ['who am i', 0.8], 'who is this', 'whos this', 'who are you', 'your name',
                'whats your name', 'what are you', 'artificial intelligence', 'is this automated',
            ],
            'arabizi' => [
                'shu esmak', 'min enta', 'enta robot', 'ento bot', 'meen enta', 'esmak',
            ],
        ],
    ],

    'language_switch' => [
        'description' => 'Reply in Arabic / English for the rest of the session',
        'tool' => null,
        'priority' => 8,
        'keywords' => [
            'ar' => [
                ['انكليزي', 0.8], ['انجليزي', 0.8], ['انجلش', 0.8], ['انكلش', 0.8], ['عربي', 0.6], 'رد بالعربي',
                'رد بالانكليزي', 'احكي انكليزي', 'احكي عربي', 'حاكيني عربي', 'حاكيني انكليزي', 'غير اللغه',
                ['اللغه', 0.6], 'لغه تانيه', 'جاوب بالعربي', 'جاوب بالانكليزي', 'اكتب انكليزي', 'اكتبلي عربي',
                'بالعربي لو سمحت', 'بالانكليزي اذا بتريد', 'ما بعرف انكليزي', 'ما بعرف عربي', 'باللغه العربيه',
                'باللغه الانكليزيه', 'انكليزيه',
            ],
            'en' => [
                ['english', 0.8], 'in english', ['arabic', 0.8], 'in arabic', 'switch language', 'change language',
                ['language', 0.6], 'reply in', 'answer in', 'talk in', 'write in english', 'arabic please',
                'i dont speak arabic', 'i dont understand arabic',
            ],
            'arabizi' => [
                ['3arabi', 0.8], ['englizi', 0.8], ['inglizi', 0.8], 'bel englizi', 'e7ki 3arabi', 'e7ki englizi',
            ],
        ],
    ],

    'delivery_inquiry' => [
        'description' => 'Delivery / takeaway (from config)',
        'tool' => null,
        'priority' => 6,
        'keywords' => [
            'ar' => [
                'توصيل', 'في توصيل', 'بتوصلو', 'توصلولي', 'توصيل للبيت', 'دليفري', 'ديليفري', 'ديلفري',
                'خدمه التوصيل', 'سفري', 'تيك اواي', 'تيك اوي',
                'بتبعتو', 'ابعتولي', 'رسوم التوصيل', 'اجره التوصيل', 'توصيل مجاني', 'بتوصلو لعندي',
                'بتوصلو عالبيت',
                'توصيل لعندي', 'بتوصلو لمنطقه', 'منطقتي', 'رسوم توصيل', 'كلفه التوصيل', 'سعر التوصيل', 'حق التوصيل',
                'توصيل سريع', 'مندوب', 'دليفيري', 'بتبعتولي', 'وصلولي', 'مناطق التوصيل', 'وقت التوصيل', 'خدمه توصيل',
                'بتوصلو لعنا', 'توصلو', 'اطلب ديليفري',
            ],
            'en' => [
                'delivery', 'deliver', 'do you deliver', 'home delivery', 'delivery fee', 'delivery charge',
                'takeaway', 'take away', 'takeout', 'to go', 'shipping',
                'send to my home',
                'deliveries', 'delivery service', 'delivery time', 'deliver to', 'delivery area', 'free delivery',
                'courier', 'door delivery',
            ],
            'arabizi' => [
                'tawsil', 'tawseel', 'twsil', 'dilivery', 'btwaslo', 'btwasslo', 'safari', 'fi tawsil',
                'twseel', 'btwaslo la3nde', 'tawsel', 'delivery 3al bet',
            ],
        ],
    ],

    'payment_methods' => [
        'description' => 'How customers can pay',
        'tool' => 'get_payment_methods',
        'priority' => 6,
        'keywords' => [
            'ar' => [
                'الدفع', 'طرق الدفع', 'طريقه الدفع', 'كيف بدفع', 'كيف ادفع', 'بدفع كاش', 'كاش', 'نقدي', 'نقدا',
                ['بطاقه', 0.6], 'فيزا', 'ماستر كارد', 'بطاقه بنكيه', 'بطاقه ائتمان', 'شام كاش', 'سيرياتيل كاش',
                ['تحويل', 0.6], 'حواله', 'بتقبلو بطاقات', 'دفع الكتروني', 'بقدر ادفع',
                'دفع بالبطاقه', 'بتقبلو', 'كاش بس', 'نقدي بس', 'كريدت كارد', 'بطاقه مصرفيه', 'ام تي ان كاش',
                'الدفع الالكتروني', ['ادفع', 0.6], ['بدفع', 0.6], 'وسائل الدفع',
            ],
            'en' => [
                'payment', ['pay', 0.8], 'payment methods', 'how to pay', 'how can i pay', 'cash', ['card', 0.6],
                'credit card', 'debit card', 'visa', 'mastercard', 'apple pay', 'contactless', 'accept cards',
                'pay by card', ['transfer', 0.6],
                'payment options', 'pay with card', 'card payment', 'cash only', 'google pay', 'paypal', 'pay cash',
            ],
            'arabizi' => [
                'daf3', 'el daf3', 'kif bedfa3', 'kif edfa3', 'kash', 'fiza', 'bta2a', 'beta2a',
                'bel bta2a', 'sham cash', 'syriatel cash',
            ],
        ],
    ],

    'offers_discounts' => [
        'description' => 'Offers, discounts and rewards',
        'tool' => 'get_rewards',
        'priority' => 6,
        'keywords' => [
            'ar' => [
                'عروض', ['عرض', 0.7], 'خصم', 'خصومات', 'تخفيض', 'تخفيضات', 'حسم', 'في عروض', 'في خصم', 'شو العروض',
                'عرض اليوم', 'مكافات', 'مكافأه', ['هدايا', 0.7], ['هديه', 0.7], ['مجاني', 0.5], ['ببلاش', 0.6],
                'كوبون', 'كود خصم', 'برومو', 'عرض خاص', 'اوفر', 'اوفرات',
                'في عرض', 'عروضكن', 'عروض اليوم', 'عرض الاسبوع', 'عروض الاسبوع', 'خصم طلاب', 'حسومات',
                'خصم للطلاب', 'واحد ببلاش', 'واحد مجانا', 'ساعه سعيده', 'هابي اور', 'بروموشن', 'كوبونات', 'برومو كود',
                ['مجانا', 0.5], 'شي ببلاش', 'العروض الحاليه',
            ],
            'en' => [
                'offers', 'offer', 'deals', ['deal', 0.8], 'discount', 'discounts', 'promo', 'promotion',
                'promotions', 'coupon', 'rewards', 'reward', ['free', 0.5], 'special offer',
                ['sale', 0.6], 'happy hour', 'any offers',
                'promo code', 'discount code', 'student discount', 'specials', 'todays special', 'bogo',
                'buy one get one',
            ],
            'arabizi' => [
                '3orood', '3roud', '3rood', '3ard', '5asm', 'khasm', 'ta5fid', '7asm', 'hadaya', 'mjani', 'bbalash',
                '5somat', 'ta5fidat', 'bromo', 'fi 5asm',
            ],
        ],
    ],

    'gift_cards_vouchers' => [
        'description' => 'Gift cards / vouchers (from config)',
        'tool' => null,
        'priority' => 7,
        'keywords' => [
            'ar' => [
                'كرت هديه', 'بطاقه هديه', 'بطاقات هدايا', 'قسيمه', 'قسائم', 'قسيمه هديه', 'فاوتشر', ['اهدي', 1.2],
                'اهديه', 'رصيد هديه', 'كرت هدايا', 'كوبون هديه', 'قسيمه شرائيه', 'هديه لصاحبي', 'هديه لحدا',
                'بطاقه شرائيه', 'كرت شرائي', 'هديه رصيد', 'بطاقه اهداء', 'كرت اهداء', 'فاوتشرات',
                'هديه بقيمه', 'قسيمه شراء',
            ],
            'en' => [
                'gift card', 'voucher', ['gift', 0.8], 'gift certificate', 'e gift', 'store credit', 'present for a friend',
                'gift for a friend', 'giftcard',
            ],
            'arabizi' => [
                'kart hdiye', 'kasime', 'gift card 3andkon',
            ],
        ],
    ],

    'jobs' => [
        'description' => 'Jobs and vacancies (from config)',
        'tool' => null,
        'priority' => 7,
        'keywords' => [
            'ar' => [
                ['شغل', 0.8], 'وظيفه', 'وظايف', 'شواغر', 'شاغر', 'توظيف', 'بدي اشتغل', 'اشتغل', 'بتوظفو',
                'فرصه عمل', 'فرص عمل', ['عمل', 0.5], 'السيره الذاتيه', 'سيره ذاتيه', 'سي في', 'باريستا', 'نادل',
                ['كاشير', 0.6], 'دوام جزئي', 'بارت تايم', 'تدريب', 'تدريب صيفي', 'طلب توظيف', 'مقابله', 'راتب',
                'معاش', 'قدم على', 'شغل عندكن', 'عم تطلبو موظفين',
            ],
            'en' => [
                'job', 'jobs', 'hiring', 'vacancy', 'vacancies', 'career', 'careers', 'work with you', 'work for you',
                'apply', 'application', 'cv', 'resume', 'barista job', 'part time', 'internship', 'employment',
                'position', 'open positions', 'salary',
            ],
            'arabizi' => [
                'shoghl', 'sho8el', 'wazife', 'wazifa', 'bde eshtghel', 'tawzif',
            ],
        ],
    ],

    'feedback_suggestion' => [
        'description' => 'Suggestions, reviews and general feedback',
        'tool' => 'get_business_information',
        'priority' => 7,
        'keywords' => [
            'ar' => [
                'اقتراح', 'اقتراحات', 'ملاحظه', 'ملاحظات', 'رايي', 'بدي قول رايي', 'تقييم', 'قيم', 'تقييمكن', 'ريفيو',
                'مراجعه', 'فيدباك', 'انطباع', 'بتمنى لو', 'لو بتضيفو', 'ضيفو', 'اعطي رايي', 'رايي بالمحل',
                'نصيحه الكن', 'عندي فكره', 'تحسين', 'حسنو', 'اقترح عليكن', 'شو رايكن لو',
                'تقييم المحل', 'اكتب تقييم',
            ],
            'en' => [
                'suggestion', 'feedback', 'review', 'leave a review', ['rate', 0.6], 'rating', 'opinion', 'my opinion',
                ['idea', 0.6], 'improve', 'improvement', ['comment', 0.6], 'google review', 'survey', 'give feedback',
                'you should add',
            ],
            'arabizi' => [
                'e2tira7', 'e2tera7', 'mula7aza', 'ra2yi', 'ta2yeem', 'feedback 3ndi',
            ],
        ],
    ],

    'insult_or_profanity' => [
        'description' => 'Insults / profanity — calm reply, no echo, offer staff',
        'tool' => 'get_business_information',
        'priority' => 9,
        'keywords' => [
            'ar' => [
                ['غبي', 1.5], ['غبيه', 1.5], ['حمار', 1.5], ['حيوان', 1.5], ['اخرس', 1.5], ['انقلع', 1.5], ['تافه', 1.5],
                ['سخيف', 1.2], ['يلعن', 1.5], ['زباله', 1.2], ['حقير', 1.5], ['اهبل', 1.5], ['فاشل', 1.2],
                ['ما بتفهم', 1.5], ['كلب', 1.2], ['جحش', 1.5], ['تيس', 1.2], ['خرا', 1.5], ['سكوت', 0.8],
                ['بوت غبي', 1.5], ['انقبر', 1.5], ['ولك', 0.6], ['مجنون', 0.8], ['حيوانه', 1.5],
            ],
            'en' => [
                ['stupid', 1.5], ['idiot', 1.5], ['dumb', 1.5], ['shut up', 1.5], ['useless', 1.2], ['fuck', 1.5],
                ['fucking', 1.5], ['shit', 1.5], ['moron', 1.5], ['sucks', 1.2], ['trash', 1.2], ['garbage', 1.2],
                ['hate you', 1.5], ['screw you', 1.5], ['wtf', 1.2], ['loser', 1.2],
            ],
            'arabizi' => [
                ['ghabi', 1.5], ['8abi', 1.5], ['7mar', 1.5], ['5ras', 1.5], ['tafeh', 1.5], ['yel3an', 1.5],
            ],
        ],
    ],

    'confirmation' => [
        'description' => 'Yes / OK',
        'tool' => null,
        'priority' => 1,
        'keywords' => [
            'ar' => [
                ['تمام', 0.6], ['اوكي', 0.6], ['ماشي', 0.6], ['ايوا', 0.6], ['ايوه', 0.6], ['اي', 0.5], ['ايه', 0.5],
                ['اه', 0.5], ['اكيد', 0.6], ['نعم', 0.6], ['موافق', 0.6], ['مزبوط', 0.6], ['صح', 0.5], ['طيب', 0.5],
                'تمام التمام', 'ماشي الحال', 'اي نعم', 'اي والله', 'بالزبط', 'اوكي تمام', ['تم', 0.5], ['يب', 0.5],
                'تمام هيك', 'هيك تمام', 'اكيد اكيد',
            ],
            'en' => [
                ['ok', 0.6], ['sure', 0.6], ['yes', 0.6], ['yep', 0.6], ['yeah', 0.6], ['yup', 0.6], ['alright', 0.6],
                'all right', ['fine', 0.5], 'sounds good', 'got it', ['cool', 0.5], 'of course', 'ok thanks', 'yes please',
            ],
            'arabizi' => [
                ['tamam', 0.6], ['tmam', 0.6], ['mashi', 0.6], ['aywa', 0.6], ['akid', 0.6], ['eh', 0.5], ['eiwa', 0.6],
                'tamam tamam', 'eh akid',
            ],
        ],
    ],

    'negation_or_cancel' => [
        'description' => 'No / cancel / never mind',
        'tool' => null,
        'priority' => 1,
        'keywords' => [
            'ar' => [
                ['لا', 0.6], ['لاء', 0.6], 'مو هيك', 'مش هيك', 'لا شكرا', 'ما بدي', 'مابدي', ['الغي', 1.0], 'الغاء',
                'الغيه', 'الغيها', 'الغاء الطلب', 'بلاها', 'خليها', ['انسى', 0.6], 'انسى الموضوع', 'ولا شي', 'مو مهم',
                'مش مهم', 'لا مشكور', 'غيرت رايي', 'تراجعت', ['خلص', 0.5], 'لا ما بدي', 'لا خلص', 'مو هاد',
            ],
            'en' => [
                ['no', 0.6], ['nope', 0.6], ['nah', 0.6], 'cancel', 'cancel it', 'cancel that', 'nevermind',
                'forget it', 'not that', 'no thanks', 'no thank you', ['stop', 0.6], 'changed my mind', ['mind', 0.6], 'not this',
                'dont want',
            ],
            'arabizi' => [
                'la2', ['laa', 0.6], 'mesh hek', 'mo hek', 'balaha', ['5alas', 0.5], ['khalas', 0.5], 'ma bade',
                'mabade', 'ilghi', '2elghi',
            ],
        ],
    ],

    'positive_feedback' => [
        'description' => 'Compliments',
        'tool' => null,
        'priority' => 2,
        'keywords' => [
            'ar' => [
                'طيبه', 'كتير طيب', 'كتير طيبه', 'زاكي', 'زاكيه', 'بتجنن', 'بجنن', 'بيجنن', 'روعه', 'رائع', 'تحفه',
                'ممتاز', 'ممتازه', 'خرافي', 'خرافيه', 'لذيذ', 'لذيذه', 'عجبني', 'عجبتني', 'حبيت', 'حبيتها', 'حبيته',
                'بتشهي', 'احلى قهوه', 'احلى كافيه', 'احلى محل', 'بتستاهلو', 'برافو', 'خدمتكن ممتازه', 'شغلكن نظيف',
                'يا سلام', 'مية مية', 'عشره على عشره', 'بيرفكت', 'بطل',
            ],
            'en' => [
                'amazing', 'awesome', 'delicious', 'tasty', 'great coffee', 'love it', 'loved', 'loved it', 'love this',
                ['perfect', 0.6], 'excellent', 'fantastic', 'wonderful', 'yummy', 'so good', 'very good', 'best coffee',
                'best cafe', 'brilliant', 'great service', 'nice place', 'lovely', 'superb', 'great job', 'well done',
                ['love', 0.6], ['great', 0.6],
            ],
            'arabizi' => [
                'zaki', 'zakie', 'btjanen', 'bjanen', 'ra2e3', 'tohfe', 'mumtaz', 'lazeez', '3ajabni', '7abbet',
            ],
        ],
    ],

    'smalltalk' => [
        'description' => 'Chit-chat not about the café',
        'tool' => null,
        'priority' => 1,
        'keywords' => [
            'ar' => [
                'عم تعمل', 'نكته', 'زهقان', 'زهقانه', 'طفشان', 'ملل', 'ملان', 'بحبك', 'حبيتك', 'تعبان', 'تعبانه',
                'نعسان', 'جوعان', 'كيف يومك', 'انت ذكي', 'انت لطيف', 'شو بتحب', 'شو هوايتك', 'قديش عمرك', 'عمرك',
                'حزين', 'ضجران', 'فاضي', 'احكيلي شي', 'سليني', 'ضحكني', 'شو عم تساوي', 'وين ساكن', 'عندك اصحاب',
                'نكت',
            ],
            'en' => [
                'joke', 'tell me something', 'bored', 'i love you', 'love you', ['you doing', 0.8], 'how was your day',
                'how is your day', 'tired', 'sleepy', 'hungry', 'whats new', 'are you smart', 'you are cool',
                'how old are you', 'where do you live', 'make me laugh', 'funny', 'sad',
            ],
            'arabizi' => [
                'zah2an', 'zahqan', 'mallet', 'b7ebak', 'ba7ebak', 'ta3ban', 'nokte', 'shu 3am ta3mel', 'tfshan',
            ],
        ],
    ],

    'out_of_scope' => [
        'description' => 'Clearly off-topic (weather, money, sport, homework…)',
        'tool' => null,
        'priority' => 1,
        'keywords' => [
            'ar' => [
                'الطقس', 'طقس', 'درجه الحراره', ['دولار', 1.5], 'سعر الدولار', 'سعر الصرف',
                ['ذهب', 1.5], ['دهب', 1.5], 'سعر الذهب', 'بيتكوين', 'مباراه', 'ماتش', 'كوره',
                'سياسه', ['مساله', 0.8], 'حللي', 'ترجم', 'فيلم', 'مسلسل', 'اغنيه', ['امتحان', 0.8],
            ],
            'en' => [
                'weather', 'forecast', ['dollar', 1.5], 'exchange rate', ['gold', 1.2], ['bitcoin', 1.5],
                ['crypto', 1.5], 'football', 'politics', 'homework',
                'translate', 'movie', 'song', 'capital of', 'meaning of life',
            ],
            'arabizi' => [
                'ta2s', 'el dahab',
            ],
        ],
    ],

    'empty_or_gibberish' => [
        'description' => 'No letters, only emojis, keyboard mashing (the matcher also short-circuits non-letter input)',
        'tool' => null,
        'priority' => 0,
        'keywords' => [
            'ar' => [
                'تست', 'تجربه', 'ءء', 'هه', 'خخ', 'بلا بلا', 'هه هه',
            ],
            'en' => [
                'asdf', 'asdfgh', 'qwerty', 'zxc', 'lol', 'lmao', 'haha', 'hahaha', 'hehe', 'hmm', 'hm', 'xyz',
                'test', 'testing', 'xd', 'jk', 'asd', 'sdf', 'hjkl', 'qwer', 'blah', 'blah blah',
            ],
            'arabizi' => [
                'hh', '5555',
            ],
        ],
    ],

    'unknown' => [
        'description' => 'Fallback when nothing matches',
        'tool' => null,
        'priority' => 0,
        'keywords' => [],
    ],
];
