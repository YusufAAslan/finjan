<?php

/*
 * Filler words ignored when scoring single-word / fuzzy matches (phrases still see them).
 * Question words (قديش، أديش، كم، بكم، وين، شو، ليش، متى، what, how, where…) are deliberately absent.
 */

return [
    'ar' => [
        'في', 'من', 'على', 'عن', 'الى', 'مع', 'يا', 'هل', 'انا', 'انت', 'انتو', 'انتم', 'هاد', 'هادا', 'هيدا',
        'هيك', 'لو', 'سمحت', 'فضلك', 'ممكن', 'عم', 'رح', 'شي', 'هلق', 'كتير', 'كثير', 'بس', 'او', 'يعني',
        'لي', 'عندي', 'اليوم', 'هذا', 'هذه', 'تبع', 'تبعكن', 'لحتى', 'حتى', 'منكن', 'الله', 'اخي', 'اخوي',
        'حبيبي', 'معلش', 'اذا', 'كمان', 'برضو', 'ياريت', 'لسا',
    ],
    'en' => [
        'the', 'an', 'is', 'are', 'am', 'me', 'my', 'you', 'your', 'to', 'of', 'for', 'on', 'in', 'at', 'and',
        'or', 'please', 'pls', 'plz', 'can', 'could', 'would', 'do', 'does', 'it', 'this', 'that', 'with',
        'any', 'some', 'there', 'have', 'get', 'be', 'we', 'us', 'just', 'like', 'want',
    ],
    'arabizi' => [
        'ya', 'ana', 'enta', 'inta', 'mn', 'men', '3ala', 'law', 'sama7t', 'mumkin', 'momken', 'hek', 'bas',
        'habibi', 'akhi', 'kaman',
    ],
];
