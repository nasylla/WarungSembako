<?php

return [
    'pickup' => [
        'name' => env('WARUNGTRI_PICKUP_NAME', 'WARUNGTRI'),
        'address' => env('WARUNGTRI_PICKUP_ADDRESS', 'Jl. Ring Road Utara No.414, Ngringin, Condongcatur, Kec. Depok, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55281'),
        'hours' => env('WARUNGTRI_PICKUP_HOURS', '05.00–11.00 WIB'),
        'phone' => env('WARUNGTRI_PICKUP_PHONE', '+62 889-8528-5404'),
        'map_url' => env('WARUNGTRI_PICKUP_MAP_URL', 'https://maps.app.goo.gl/c97XekBwVBJGxCFM9'),
    ],
    'payments' => [
        'qris_code' => env('WARUNGTRI_QRIS_CODE'),
    ],
];
