<?php

/*
 * Real-world style customer messages (Syrian dialect, MSA, English, Arabizi) with the
 * expected intent and, optionally, a product (English name) that must be detected.
 */

return [
    // greeting
    ['مرحبا', 'greeting'],
    ['هلا والله', 'greeting'],
    ['السلام عليكم', 'greeting'],
    ['صباح الخير', 'greeting'],
    ['مسا الخير شباب', 'greeting'],
    ['كيفكن', 'greeting'],
    ['hello', 'greeting'],
    ['hi there', 'greeting'],
    ['marhaba', 'greeting'],
    ['mar7aba kifak', 'greeting'],

    // thanks
    ['شكرا كتير', 'thanks'],
    ['يسلمو ايديكن', 'thanks'],
    ['مشكورين', 'thanks'],
    ['الله يعطيك العافية', 'thanks'],
    ['thanks a lot', 'thanks'],
    ['thank you so much', 'thanks'],
    ['shukran', 'thanks'],
    ['ya3tik el 3afye', 'thanks'],

    // goodbye
    ['مع السلامة', 'goodbye'],
    ['باي', 'goodbye'],
    ['يلا بخاطرك', 'goodbye'],
    ['تصبحو على خير', 'goodbye'],
    ['bye', 'goodbye'],
    ['see you later', 'goodbye'],
    ['ma3 el salame', 'goodbye'],

    // menu
    ['شو عندكن؟', 'menu'],
    ['ابعتلي المنيو لو سمحت', 'menu'],
    ['بدي شوف المنيو', 'menu'],
    ['شو في عندكن مشروبات', 'menu'],
    ['what do you have', 'menu'],
    ['can I see the menu', 'menu'],
    ['shu 3ndkon', 'menu'],
    ['القائمة', 'menu'],

    // price_inquiry
    ['قديش سعر اللاتيه؟', 'price_inquiry', 'Latte'],
    ['أديش الكابتشينو', 'price_inquiry', 'Cappuccino'],
    ['بكم الموكا', 'price_inquiry', 'Mocha'],
    ['كم سعر وافل نوتيلا', 'price_inquiry', 'Nutella Waffle'],
    ['شو اسعار الميلك شيك', 'price_inquiry'],
    ['how much is the latte', 'price_inquiry', 'Latte'],
    ['price of iced latte', 'price_inquiry', 'Iced Latte'],
    ['kdeish el latte', 'price_inquiry', 'Latte'],
    ['2adesh el cappuccino', 'price_inquiry', 'Cappuccino'],
    ['بقديش الاسبريسو', 'price_inquiry', 'Espresso'],
    ['قديش حق الفرابيه', 'price_inquiry', 'Coffee Frappé'],
    ['السعر لو سمحت', 'price_inquiry'],

    // product_search
    ['عندكن موهيتو؟', 'product_search'],
    ['بدي اطلب لاتيه بارد', 'product_search', 'Iced Latte'],
    ['في عندكن وافل لوتس؟', 'product_search', 'Lotus Waffle'],
    ['شو بتنصحني اشرب شي بارد', 'product_search'],
    ['do you have mojito', 'product_search'],
    ['I want a caramel latte', 'product_search', 'Caramel Latte'],
    ['bade 2ahwe', 'product_search'],
    ['عطيني كابوتشينو', 'product_search', 'Cappuccino'],
    ['بدي بوظة فستق', 'product_search', 'Pistachio Ice Cream'],
    ['متوفر سحلب؟', 'product_search', 'Sahlab'],
    ['لاتيه', 'product_search', 'Latte'],
    ['لاتيع', 'product_search', 'Latte'],

    // loyalty_points
    ['كم نقطة عندي', 'loyalty_points'],
    ['قديش نقاطي', 'loyalty_points'],
    ['شو رصيدي', 'loyalty_points'],
    ['بدي اعرف نقاطي', 'loyalty_points'],
    ['how many points do I have', 'loyalty_points'],
    ['my points', 'loyalty_points'],
    ['kdeish n2ati', 'loyalty_points'],
    ['نقاط رقم 0933123456', 'loyalty_points'],

    // business_hours
    ['ايمت بتفتحو؟', 'business_hours'],
    ['لايمتى فاتحين اليوم', 'business_hours'],
    ['شو الدوام عندكن', 'business_hours'],
    ['فاتحين هلق؟', 'business_hours'],
    ['what are your opening hours', 'business_hours'],
    ['are you open now', 'business_hours'],
    ['emta btefta7o', 'business_hours'],

    // address_location
    ['وين محلكن؟', 'address_location'],
    ['وينكن', 'address_location'],
    ['شو العنوان', 'address_location'],
    ['كيف بوصل لعندكن', 'address_location'],
    ['where are you located', 'address_location'],
    ['send me the location', 'address_location'],
    ['wen el ma7al', 'address_location'],

    // phone_contact
    ['شو رقمكن', 'phone_contact'],
    ['بدي رقم التلفون', 'phone_contact'],
    ['عندكن واتساب؟', 'phone_contact'],
    ["what's your phone number", 'phone_contact'],
    ['ra2mkon please', 'phone_contact'],
    ['كيف اتواصل معكن', 'phone_contact'],

    // human_support
    ['بدي احكي مع موظف', 'human_support'],
    ['بدي حدا يساعدني', 'human_support'],
    ['انت بوت؟', 'human_support'],
    ['I want to talk to a real person', 'human_support'],
    ['customer service', 'human_support'],
    ['bde a7ki m3 7ada', 'human_support'],

    // complaint
    ['عندي شكوى', 'complaint'],
    ['الطلب وصل غلط', 'complaint'],
    ['الخدمة سيئة', 'complaint'],
    ['انا مو مبسوط من الطلب', 'complaint'],
    ['I want to complain', 'complaint'],
    ['the service was terrible', 'complaint'],
    ['za3lan mnkon', 'complaint'],

    // delivery_inquiry
    ['في توصيل؟', 'delivery_inquiry'],
    ['بتوصلو لعندي', 'delivery_inquiry'],
    ['عندكن دليفري', 'delivery_inquiry'],
    ['do you deliver', 'delivery_inquiry'],
    ['home delivery?', 'delivery_inquiry'],
    ['fi tawsil', 'delivery_inquiry'],

    // payment_methods
    ['كيف بدفع؟', 'payment_methods'],
    ['بتقبلو فيزا؟', 'payment_methods'],
    ['في دفع كاش', 'payment_methods'],
    ['can I pay by card', 'payment_methods'],
    ['payment methods', 'payment_methods'],
    ['kif bedfa3', 'payment_methods'],

    // offers_discounts
    ['في عروض اليوم؟', 'offers_discounts'],
    ['عندكن خصومات', 'offers_discounts'],
    ['شو العروض', 'offers_discounts'],
    ['any offers today', 'offers_discounts'],
    ['do you have discounts', 'offers_discounts'],
    ['3orood', 'offers_discounts'],

    // regression: natural phrasings found while probing
    ['يا هلا فيكن', 'greeting'],
    ['قداش سعر الاسبريسو', 'price_inquiry', 'Espresso'],
    ['how much for a mocha', 'price_inquiry', 'Mocha'],
    ['adeish el mocha', 'price_inquiry', 'Mocha'],
    ['جبلي واحد موكا', 'product_search', 'Mocha'],
    ['بدي شاي بالنعنع', 'product_search', 'Green Tea with Mint'],
    ['what is my balance', 'loyalty_points'],
    ['الساعة كم بتسكرو', 'business_hours'],
    ['بدي اتكلم مع حدا', 'human_support'],
    ['القهوه كانت بارده', 'complaint'],
    ['الطلب اتأخر كتير', 'complaint'],
    ['can i pay with visa', 'payment_methods'],

    // unknown
    ['asdkjhasd', 'unknown'],
    ['ok', 'unknown'],
    ['بدي روح عالجامعة', 'unknown'],
    ['الطقس حلو', 'unknown'],
    ['what is the meaning of life', 'unknown'],
    ['12345', 'unknown'],
];
