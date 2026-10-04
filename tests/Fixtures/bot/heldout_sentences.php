<?php

/*
 * HELD-OUT evaluation set — written before any keyword tuning and never copied into keywords.
 * [message, expected intent]. Syrian dialect majority, plus MSA, English, Arabizi, mixed, typos.
 * Improve the bot by generalising keywords, not by pasting these sentences.
 */

return [
    // greeting
    ['مرحبا كيفكم شباب', 'greeting'],
    ['هلا هلا', 'greeting'],
    ['اهلين، في حدا؟', 'greeting'],
    ['صباحو يا جماعة', 'greeting'],
    ['مسا الخير عليكن', 'greeting'],
    ['good morning guys', 'greeting'],
    ['hiii', 'greeting'],
    ['salamo 3aleikom', 'greeting'],

    // thanks
    ['يسلمو كتير على المساعدة', 'thanks'],
    ['مشكور خيي', 'thanks'],
    ['الف شكر الكن', 'thanks'],
    ['thank youuu', 'thanks'],
    ['thx', 'thanks'],
    ['شكراا', 'thanks'],
    ['merci ktir', 'thanks'],
    ['الله يعطيكم العافية', 'thanks'],

    // goodbye
    ['يلا باي', 'goodbye'],
    ['منشوفكن بعدين', 'goodbye'],
    ['خلص تمام، مع السلامة', 'goodbye'],
    ['bye for now', 'goodbye'],
    ['see u', 'goodbye'],
    ['الله معكن', 'goodbye'],
    ['تصبحوا على خير', 'goodbye'],
    ['b5atrak', 'goodbye'],

    // menu
    ['ممكن تبعتلي المنيو كامل؟', 'menu'],
    ['شو في عندكن اليوم', 'menu'],
    ['شو بتبيعوا', 'menu'],
    ['فرجيني القائمة لو سمحت', 'menu'],
    ["what's on the menu today", 'menu'],
    ['can you send me the menu pls', 'menu'],
    ['shu fi 3andkon lyom', 'menu'],
    ['عندكن منيو عالموقع؟', 'menu'],

    // price_inquiry
    ['قديش حق كاسة الشاي', 'price_inquiry'],
    ['بقديش الموهيتو الفراولة', 'price_inquiry'],
    ['ممكن تقلي قديش سعر الفلات وايت', 'price_inquiry'],
    ['كم سعر الكورتادو؟', 'price_inquiry'],
    ['how much is an espresso', 'price_inquiry'],
    ['price for a cappuccino?', 'price_inquiry'],
    ['adesh se3r el mocha', 'price_inquiry'],
    ['قد يش الوافل نوتيلا', 'price_inquiry'],
    ['شو أسعار العصاير عندكن', 'price_inquiry'],

    // product_search
    ['عندكن آيس لاتيه؟', 'product_search'],
    ['بدي واحد كابتشينو لو سمحت', 'product_search'],
    ['في عندكم ميلك شيك لوتس', 'product_search'],
    ['بدي latte بارد', 'product_search'],
    ['do you have pistachio latte', 'product_search'],
    ["I'd like a mojito", 'product_search'],
    ['bade waffle nutella', 'product_search'],
    ['بدي اطلب سحلب سخن', 'product_search'],

    // loyalty_points
    ['قديش صار رصيد نقاطي؟', 'loyalty_points'],
    ['شوفلي كم نقطة معي', 'loyalty_points'],
    ['نقاطي قديش صارو', 'loyalty_points'],
    ['how many points have i got', 'loyalty_points'],
    ['check my loyalty points please', 'loyalty_points'],
    ['my balance?', 'loyalty_points'],
    ['kam n2ta 3ndi', 'loyalty_points'],
    ['بدي اعرف رصيدي بالبطاقة', 'loyalty_points'],

    // business_hours
    ['هلق فاتحين؟', 'business_hours'],
    ['لوين بتضلو فاتحين الليلة؟', 'business_hours'],
    ['ايمتى بتفتحوا الصبح', 'business_hours'],
    ['الساعة كم بتسكروا اليوم', 'business_hours'],
    ['what time do you close tonight', 'business_hours'],
    ['are you open right now?', 'business_hours'],
    ['emta bt2felo', 'business_hours'],
    ['شو مواعيد الدوام عندكن', 'business_hours'],

    // address_location
    ['وين مكانكن بالضبط؟', 'address_location'],
    ['ابعتلي الموقع عالخريطة', 'address_location'],
    ['كيف فيني وصل لعندكن', 'address_location'],
    ['وين فرعكم', 'address_location'],
    ['where exactly are you', 'address_location'],
    ['send me your location pls', 'address_location'],
    ['wen mahalkon', 'address_location'],
    ['شو عنوان الكافيه', 'address_location'],

    // phone_contact
    ['بدي رقم تلفونكن', 'phone_contact'],
    ['شو رقم الواتس تبعكن', 'phone_contact'],
    ['كيف فيني اتصل فيكم', 'phone_contact'],
    ['رقمكم لو سمحت', 'phone_contact'],
    ['can i have your phone number', 'phone_contact'],
    ['whats your whatsapp', 'phone_contact'],
    ['ra2m el telefon', 'phone_contact'],
    ['عطيني رقم للتواصل', 'phone_contact'],

    // human_support
    ['بدي احكي مع حدا من الموظفين', 'human_support'],
    ['فيني احكي مع شخص حقيقي؟', 'human_support'],
    ['وصلني بموظف لو سمحت', 'human_support'],
    ['بدي المسؤول', 'human_support'],
    ['i need to speak to a human', 'human_support'],
    ['connect me to staff please', 'human_support'],
    ['bade a7ki ma3 mwazaf', 'human_support'],
    ['ممكن حدا يتصل فيني', 'human_support'],

    // complaint
    ['الخدمة كانت كتير سيئة اليوم', 'complaint'],
    ['القهوة كانت باردة وطعمها مو طيب', 'complaint'],
    ['عندي شكوى على الطلب', 'complaint'],
    ['جابولي طلب غلط', 'complaint'],
    ['the coffee was cold and bad', 'complaint'],
    ['very disappointed with the service', 'complaint'],
    ['el 5edme kanet se2a', 'complaint'],
    ['بدي اشتكي الموظف كان قليل ذوق', 'complaint'],

    // delivery_inquiry
    ['بتوصلوا لعند البيت؟', 'delivery_inquiry'],
    ['في عندكن خدمة توصيل', 'delivery_inquiry'],
    ['قديش اجرة التوصيل', 'delivery_inquiry'],
    ['بتوصلو للمزة؟', 'delivery_inquiry'],
    ['do you do delivery', 'delivery_inquiry'],
    ['can you deliver to my place', 'delivery_inquiry'],
    ['fi delivery?', 'delivery_inquiry'],
    ['بدي اطلب ديليفري', 'delivery_inquiry'],

    // payment_methods
    ['بتقبلو دفع بالبطاقة؟', 'payment_methods'],
    ['فيني ادفع شام كاش', 'payment_methods'],
    ['الدفع كاش بس؟', 'payment_methods'],
    ['كيف طرق الدفع عندكن', 'payment_methods'],
    ['do you accept credit cards', 'payment_methods'],
    ['can i pay cash', 'payment_methods'],
    ['fi daf3 bel bta2a', 'payment_methods'],
    ['بتاخدو فيزا', 'payment_methods'],

    // offers_discounts
    ['في عروض هالاسبوع؟', 'offers_discounts'],
    ['عندكن خصم للطلاب', 'offers_discounts'],
    ['شو العروض الحالية', 'offers_discounts'],
    ['في شي ببلاش؟', 'offers_discounts'],
    ['any deals today', 'offers_discounts'],
    ['do you have promo codes', 'offers_discounts'],
    ['fi 3orood', 'offers_discounts'],
    ['في حسومات على المشروبات', 'offers_discounts'],

    // confirmation
    ['تمام', 'confirmation'],
    ['اوكي', 'confirmation'],
    ['ماشي', 'confirmation'],
    ['ايوا', 'confirmation'],
    ['اي اكيد', 'confirmation'],
    ['ok', 'confirmation'],
    ['sure', 'confirmation'],
    ['tmm', 'confirmation'],

    // negation_or_cancel
    ['لا', 'negation_or_cancel'],
    ['لا مو هيك', 'negation_or_cancel'],
    ['الغي الطلب', 'negation_or_cancel'],
    ['لا خلص الغيها', 'negation_or_cancel'],
    ['no', 'negation_or_cancel'],
    ['cancel', 'negation_or_cancel'],
    ['never mind', 'negation_or_cancel'],
    ['la2', 'negation_or_cancel'],

    // positive_feedback
    ['القهوة كتير طيبة', 'positive_feedback'],
    ['عجبني الوافل كتير', 'positive_feedback'],
    ['روعة الخدمة عندكن', 'positive_feedback'],
    ['المكان بجنن', 'positive_feedback'],
    ['loved the latte', 'positive_feedback'],
    ['amazing coffee', 'positive_feedback'],
    ['delicious!', 'positive_feedback'],
    ['ktir zaki', 'positive_feedback'],
    ['تحفة', 'positive_feedback'],

    // loyalty_info
    ['كيف بجمع نقاط', 'loyalty_info'],
    ['كيف استبدل نقاطي بهدية', 'loyalty_info'],
    ['كيف بسجل بالعضوية', 'loyalty_info'],
    ['شو فايدة كرت العضوية', 'loyalty_info'],
    ['كم نقطة بكل طلب بتنحسب', 'loyalty_info'],
    ['how do i earn points', 'loyalty_info'],
    ['how to redeem my points', 'loyalty_info'],
    ['كيف بصير عضو بالنادي', 'loyalty_info'],

    // account_help
    ['نسيت كلمة السر', 'account_help'],
    ['ما عم اقدر سجل دخول', 'account_help'],
    ['كيف بعمل حساب جديد', 'account_help'],
    ['بدي غير رقم تلفوني بالحساب', 'account_help'],
    ['i forgot my password', 'account_help'],
    ['login not working', 'account_help'],
    ['how do i create an account', 'account_help'],
    ['nsit el password', 'account_help'],

    // order_status
    ['وين طلبي؟', 'order_status'],
    ['شو صار بطلبي', 'order_status'],
    ['لسا ما وصل الطلب', 'order_status'],
    ['متى بيوصل الطلب', 'order_status'],
    ['طلبي متأخر كتير وين صار', 'order_status'],
    ['where is my order', 'order_status'],
    ['order status please', 'order_status'],
    ['wen talabi', 'order_status'],

    // order_how
    ['كيف بقدر اطلب منكن', 'order_how'],
    ['كيف بعمل طلب عالموقع', 'order_how'],
    ['بدي اطلب اونلاين كيف', 'order_how'],
    ['شو طريقة الطلب', 'order_how'],
    ['how can i order', 'order_how'],
    ['how do i place an order', 'order_how'],
    ['kif bot2lob', 'order_how'],
    ['فيني اطلب من التطبيق؟', 'order_how'],

    // reservation
    ['بدي احجز طاولة لاربع اشخاص', 'reservation'],
    ['فيني احجز لبكرا المسا', 'reservation'],
    ['عندكن حجوزات؟', 'reservation'],
    ['لازم احجز قبل ما اجي؟', 'reservation'],
    ['can i reserve a table', 'reservation'],
    ['booking for 6 people tonight', 'reservation'],
    ['bade e7joz tawle', 'reservation'],
    ['في امكانية حجز طاولة برا', 'reservation'],

    // facilities
    ['في واي فاي عندكن؟', 'facilities'],
    ['شو باسوورد الواي فاي', 'facilities'],
    ['في مكان للسيارات', 'facilities'],
    ['عندكن جلسة برا', 'facilities'],
    ['is there wifi', 'facilities'],
    ['do you have parking', 'facilities'],
    ['مسموح التدخين جوا؟', 'facilities'],
    ['في كراسي للاطفال', 'facilities'],

    // dietary_allergy
    ['عندي حساسية من المكسرات', 'dietary_allergy'],
    ['في شي خالي من الغلوتين', 'dietary_allergy'],
    ['الحليب النباتي متوفر؟', 'dietary_allergy'],
    ['انا عندي سكري شو بقدر اشرب', 'dietary_allergy'],
    ['is it halal', 'dietary_allergy'],
    ['any vegan options', 'dietary_allergy'],
    ["i'm lactose intolerant", 'dietary_allergy'],
    ['الوافل فيه بيض؟', 'dietary_allergy'],

    // product_details
    ['شو مكونات الموكا', 'product_details'],
    ['كم سعرة حرارية بالفرابيه', 'product_details'],
    ['الكابتشينو فيه كافيين كتير؟', 'product_details'],
    ['شو حجم الكاسة', 'product_details'],
    ["what's in the iced latte", 'product_details'],
    ['how many calories in a milkshake', 'product_details'],
    ['which sizes do you have', 'product_details'],
    ['في حجم كبير؟', 'product_details'],

    // recommendation
    ['شو بتنصحني اشرب؟', 'recommendation'],
    ['شو اطيب شي عندكن', 'recommendation'],
    ['شو اكتر شي بينطلب', 'recommendation'],
    ['شو الافضل عندكن', 'recommendation'],
    ['what do you recommend', 'recommendation'],
    ['whats your best seller', 'recommendation'],
    ['surprise me', 'recommendation'],
    ['shu btnsa7ni', 'recommendation'],

    // catering_events
    ['بدي طلبية كبيرة لحفلة', 'catering_events'],
    ['عندي عيد ميلاد بدي ضيافة', 'catering_events'],
    ['بتعملوا تقديمات لاجتماعات الشركة', 'catering_events'],
    ['بدي طلبية لـ 30 شخص', 'catering_events'],
    ['do you do catering', 'catering_events'],
    ['party order for 20 people', 'catering_events'],
    ['corporate event coffee', 'catering_events'],
    ['كاترينغ لعرس', 'catering_events'],

    // about_cafe
    ['مين انتو؟', 'about_cafe'],
    ['شو قصة فنجان', 'about_cafe'],
    ['من امتى فاتحين المحل', 'about_cafe'],
    ['مين صاحب الكافيه', 'about_cafe'],
    ['tell me about the cafe', 'about_cafe'],
    ["what's your story", 'about_cafe'],
    ['who owns finjan', 'about_cafe'],
    ['احكيلي عن المحل', 'about_cafe'],

    // bot_identity
    ['انت مين؟', 'bot_identity'],
    ['انت روبوت؟', 'bot_identity'],
    ['شو اسمك', 'bot_identity'],
    ['مين عم يحكيني', 'bot_identity'],
    ['are you a real person', 'bot_identity'],
    ['who am i talking to', 'bot_identity'],
    ['is this a bot', 'bot_identity'],
    ['enta bot?', 'bot_identity'],

    // language_switch
    ['احكي معي انكليزي', 'language_switch'],
    ['رد بالعربي لو سمحت', 'language_switch'],
    ['بالانجليزي please', 'language_switch'],
    ['english please', 'language_switch'],
    ['speak arabic', 'language_switch'],
    ['can you reply in english', 'language_switch'],
    ['bel 3arabi', 'language_switch'],
    ['عربي لو سمحت', 'language_switch'],

    // special_hours
    ['فاتحين بالعيد؟', 'special_hours'],
    ['شو دوامكن برمضان', 'special_hours'],
    ['الجمعة بتفتحوا؟', 'special_hours'],
    ['بالعطل الرسمية فاتحين', 'special_hours'],
    ['are you open on friday', 'special_hours'],
    ['ramadan opening hours', 'special_hours'],
    ['holiday hours?', 'special_hours'],
    ['eid hours', 'special_hours'],

    // feedback_suggestion
    ['عندي اقتراح للمحل', 'feedback_suggestion'],
    ['بدي اعطي رأيي بالخدمة', 'feedback_suggestion'],
    ['وين فيني اكتب تقييم', 'feedback_suggestion'],
    ['عندي ملاحظة صغيرة', 'feedback_suggestion'],
    ['i have a suggestion', 'feedback_suggestion'],
    ['where can i leave a review', 'feedback_suggestion'],
    ['i want to give feedback', 'feedback_suggestion'],
    ['3ndi e2tera7', 'feedback_suggestion'],

    // jobs
    ['عندكن شغل؟', 'jobs'],
    ['بدي اشتغل عندكن', 'jobs'],
    ['في شواغر؟', 'jobs'],
    ['وين بعت السيرة الذاتية', 'jobs'],
    ['are you hiring', 'jobs'],
    ['job vacancies?', 'jobs'],
    ['where do i send my cv', 'jobs'],
    ['بدي قدم على وظيفة باريستا', 'jobs'],

    // gift_cards_vouchers
    ['عندكن كرت هدية؟', 'gift_cards_vouchers'],
    ['بدي اشتري قسيمة هدية لصاحبي', 'gift_cards_vouchers'],
    ['في gift card', 'gift_cards_vouchers'],
    ['فيني اهدي رصيد لحدا', 'gift_cards_vouchers'],
    ['do you sell gift cards', 'gift_cards_vouchers'],
    ['voucher for a friend', 'gift_cards_vouchers'],
    ['gift voucher', 'gift_cards_vouchers'],
    ['قسائم شرائية', 'gift_cards_vouchers'],

    // insult_or_profanity
    ['انت غبي', 'insult_or_profanity'],
    ['شو هالبوت التافه', 'insult_or_profanity'],
    ['يلعن هيك خدمة', 'insult_or_profanity'],
    ['اخرس', 'insult_or_profanity'],
    ['you are stupid', 'insult_or_profanity'],
    ['stupid bot', 'insult_or_profanity'],
    ['shut up', 'insult_or_profanity'],
    ['حمار', 'insult_or_profanity'],

    // smalltalk
    ['شو عم تعمل؟', 'smalltalk'],
    ['قلي نكتة', 'smalltalk'],
    ['انا زهقان', 'smalltalk'],
    ['بحبك', 'smalltalk'],
    ['tell me a joke', 'smalltalk'],
    ['im bored', 'smalltalk'],
    ['what are you doing', 'smalltalk'],
    ['تعبان كتير اليوم', 'smalltalk'],

    // out_of_scope
    ['شو الطقس بكرا', 'out_of_scope'],
    ['قديش سعر الدولار اليوم', 'out_of_scope'],
    ['مين ربح المباراة مبارح', 'out_of_scope'],
    ['حللي هالمسألة', 'out_of_scope'],
    ["what's the weather like", 'out_of_scope'],
    ['bitcoin price', 'out_of_scope'],
    ['who won the football game', 'out_of_scope'],
    ['سعر الذهب اليوم', 'out_of_scope'],

    // empty_or_gibberish
    ['😂😂😂', 'empty_or_gibberish'],
    ['...', 'empty_or_gibberish'],
    ['؟؟؟', 'empty_or_gibberish'],
    ['!!!', 'empty_or_gibberish'],
    ['👍', 'empty_or_gibberish'],
    ['🙏🙏', 'empty_or_gibberish'],
    ['☕☕', 'empty_or_gibberish'],
    ['???', 'empty_or_gibberish'],
];
