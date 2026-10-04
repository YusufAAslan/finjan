<?php

/*
 * Messages that must NOT produce a café intent: gibberish, off-topic, ambiguous single words.
 * Acceptable outcomes: unknown, out_of_scope or empty_or_gibberish.
 */

return [
    'asdfgh', 'qwerty', 'kjhkjh', 'xyz', 'ههههههه', 'هههه', 'lol', 'hmm', 'aaaaaa', 'test', 'تجربة',
    'شو', 'كيف', 'في', 'من', 'هاد', 'the', 'is', 'and', 'بدي', 'ممكن', 'يعني', 'لو', 'اذا', 'why',
    'ليش', '1234', '0933123456', 'random text here',
    'السيارة خربانة', 'بدي روح عالبيت', 'اخي العزيز', 'يا جماعة', 'رح سافر بكرا', 'ابني عنده امتحان',
    'بدي نام', 'الله يرحمه', 'شو اسم هالغنية', 'translate this', 'what is 2+2', 'capital of france',
    'my car broke down', 'the cat is sleeping', 'بدي اشتري سيارة', 'الولد عم يلعب برا',
];
