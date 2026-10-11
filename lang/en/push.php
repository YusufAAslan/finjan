<?php

return [
    'consent' => [
        'title' => 'Get points notifications',
        'body' => 'We will notify you on this device when you earn points, when your balance is adjusted, or when points are reversed after a refund. You can turn this off at any time.',
        'enable' => 'Turn on notifications',
        'dismiss' => 'Not now',
    ],
    'status' => [
        'enabled' => 'Notifications are on for this device.',
        'disabled' => 'Notifications are off for this device.',
        'turn_off' => 'Turn off notifications',
        'denied' => 'Notifications are blocked in your browser settings. Allow them there to turn them on.',
        'unsupported' => 'This browser does not support notifications. On iPhone, add Finjan to your Home Screen first.',
    ],
    'events' => [
        'earned' => [
            'title' => 'You earned :points points',
            'body' => 'Order #:number. Your balance is now :balance points.',
        ],
        'added' => [
            'title' => ':points points added to your account',
            'body' => 'Your balance is now :balance points.',
        ],
        'deducted' => [
            'title' => ':points points deducted from your account',
            'body' => 'Your balance is now :balance points.',
        ],
        'reversed' => [
            'title' => ':points points reversed',
            'body' => 'Order #:number was refunded. Your balance is now :balance points.',
        ],
        'order_confirmed' => [
            'title' => 'Order :number confirmed',
            'body' => 'We received your order and are getting started.',
        ],
        'order_ready' => [
            'title' => 'Order :number is ready',
            'body' => 'Your order is ready for pickup.',
        ],
        'order_out_for_delivery' => [
            'title' => 'Order :number is on its way',
            'body' => 'Our driver is on the way to you. Please keep your phone close.',
        ],
        'order_cancelled' => [
            'title' => 'Order :number was cancelled',
            'body' => 'Open the order to see the details.',
        ],
    ],
    'subscribed' => 'Notifications turned on.',
    'error' => 'We could not update your notification settings. Please try again.',
];
