<?php

return [

    /*
    | Delivery. All prices are in cents. An order is delivered for free when it
    | costs enough OR has enough different products. Otherwise the customer
    | pays the fee of their region.
    */
    'delivery' => [
        'free_from' => (int) env('SHOP_FREE_DELIVERY_FROM', 1000),
        'free_products' => (int) env('SHOP_FREE_DELIVERY_PRODUCTS', 2),
        'fee_phnom_penh' => (int) env('SHOP_DELIVERY_FEE_PHNOM_PENH', 150),
        'fee_province' => (int) env('SHOP_DELIVERY_FEE_PROVINCE', 200),
    ],

    // Admins are warned about options with this many pieces left, or fewer.
    'low_stock' => (int) env('SHOP_LOW_STOCK', 10),

    // Shows "Official store, 100% authentic" instead of the note that this is
    // a student project. Turn it on only when real products are on sale.
    'official' => (bool) env('SHOP_OFFICIAL', false),

    // Only on for the separate admin site that "composer dev" starts. Its home
    // page is the admin and not the shop.
    'admin_site' => (bool) env('SHOP_ADMIN_SITE', false),

    // The same for the live shop: a second address, like admin.example.com, whose
    // home page is the admin. Without https:// in front.
    'admin_host' => env('SHOP_ADMIN_HOST'),

];
