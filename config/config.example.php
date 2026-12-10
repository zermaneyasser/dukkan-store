<?php
/**
 * Copy this file to config.php and fill in your own values.
 * config.php is ignored by git so real passwords are never published.
 */
return [
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'dukkan',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'          => 'دُكّان',
        'tagline'       => 'كل ما تحتاجه من التقنية في مكان واحد',
        'whatsapp'      => '966500000000', // store WhatsApp number, digits only
        'base_url'      => '',          // e.g. '' for domain root, or '/dukkan' for a sub-folder
        'currency'      => 'ر.س',
        'shipping_fee'  => 25,          // flat shipping fee
        'free_shipping' => 500,         // free shipping when subtotal >= this (0 = disabled)
        'per_page'      => 8,           // products per page
        'debug'         => false,       // true shows detailed errors (never on a live server)
    ],
];
