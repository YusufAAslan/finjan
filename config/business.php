<?php

/*
 * Public café details used by the website chat bot. Anything left null makes the bot say it
 * doesn't have that information and point to the phone / an in-store visit.
 * Bilingual texts: fill both 'ar' and 'en'.
 */

return [
    'currency' => env('APP_CURRENCY', 'SYP'),
    'loyalty_points_per_product' => (int) env('LOYALTY_POINTS_PER_PRODUCT', 1),

    'contact' => [
        'opening_hours' => env('BUSINESS_HOURS'),     // free text shown as-is, e.g. "يومياً 9 ص – 12 ل / Daily 9am–12am"
        'address' => env('BUSINESS_ADDRESS'),
        'phone' => env('BUSINESS_PHONE'),             // e.g. +963 11 123 4567
        'whatsapp' => env('BUSINESS_WHATSAPP'),       // international digits, e.g. 963933123456 → wa.me link
        'maps_url' => env('BUSINESS_MAPS_URL'),
    ],

    // Used to say "we're open/closed now". 24h "HH:MM"; closes_at earlier than opens_at = after midnight.
    'hours' => [
        'opens_at' => env('BUSINESS_OPENS_AT'),       // e.g. 09:00
        'closes_at' => env('BUSINESS_CLOSES_AT'),     // e.g. 00:00
        'timezone' => env('BUSINESS_TIMEZONE', 'Asia/Damascus'),
        // TODO fill: Ramadan / Eid / Friday / public-holiday hours.
        'special' => ['ar' => null, 'en' => null],
    ],

    'delivery' => [
        'available' => null,                          // TODO fill: true / false (null = "call us to ask")
        'area' => ['ar' => null, 'en' => null],       // e.g. "المزة، المالكي، أبو رمانة"
        'fee' => ['ar' => null, 'en' => null],        // e.g. "5,000 ل.س"
    ],

    // Optional extra lines appended to the payment / offers answers (methods and rewards come from the app).
    'payment_note' => ['ar' => null, 'en' => null],
    'offers_note' => ['ar' => null, 'en' => null],

    // TODO fill: true / false for each; null entries are not mentioned. The Wi-Fi password is never given by the bot.
    'facilities' => [
        'wifi' => null,
        'power_outlets' => null,
        'air_conditioning' => null,
        'parking' => null,
        'outdoor_seating' => null,
        'family_seating' => null,
        'kids_area' => null,
        'high_chairs' => null,
        'wheelchair_access' => null,
        'pets' => null,
        'smoking_area' => null,
    ],

    // TODO fill: how points are redeemed, e.g. "اعرض بطاقتك الرقمية عند الكاشير".
    'loyalty_redeem' => ['ar' => null, 'en' => null],

    // TODO fill: a short paragraph about the café.
    'about' => ['ar' => null, 'en' => null],

    // TODO fill: null = not offered / unknown → the bot gives the contact details instead.
    'reservations' => ['ar' => null, 'en' => null],
    'catering' => ['ar' => null, 'en' => null],
    'gift_cards' => ['ar' => null, 'en' => null],
    'jobs' => ['ar' => null, 'en' => null],        // e.g. "ابعت سيرتك الذاتية على jobs@finjan.cafe"
];
