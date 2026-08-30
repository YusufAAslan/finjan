<?php

return [
    'currency' => env('APP_CURRENCY', 'SYP'),
    'loyalty_points_per_product' => (int) env('LOYALTY_POINTS_PER_PRODUCT', 1),
];
