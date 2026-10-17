<?php

return [
    'currency' => env('APP_CURRENCY', 'SYP'),
    'loyalty_points_per_product' => (int) env('LOYALTY_POINTS_PER_PRODUCT', 1),

    // Online ordering (cart, checkout, delivery). Amounts are in the shop currency.
    'shop' => [
        'delivery_enabled' => (bool) env('SHOP_DELIVERY_ENABLED', true),
        'delivery_fee' => (float) env('SHOP_DELIVERY_FEE', 5000),
        // Delivery is free once the discounted subtotal reaches this amount (0 = never free).
        'free_delivery_over' => (float) env('SHOP_FREE_DELIVERY_OVER', 100000),
        // Smallest accepted subtotal for a delivery order (0 = no minimum).
        'delivery_min_order' => (float) env('SHOP_DELIVERY_MIN_ORDER', 20000),
        'max_item_quantity' => (int) env('SHOP_MAX_ITEM_QUANTITY', 20),
        'max_cart_lines' => (int) env('SHOP_MAX_CART_LINES', 30),
        'max_addresses' => (int) env('SHOP_MAX_ADDRESSES', 10),
        // Carts of visitors who never signed in are pruned after this many idle days.
        'guest_cart_days' => (int) env('SHOP_GUEST_CART_DAYS', 30),
    ],
];
