<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Kontak WhatsApp
    |--------------------------------------------------------------------------
    | Nomor ditulis dalam format internasional tanpa tanda + dan tanpa spasi.
    */
    'whatsapp' => env('SEWAJAS_WHATSAPP', '6281219094805'),

    'whatsapp_text' => env(
        'SEWAJAS_WHATSAPP_TEXT',
        'Halo PW_SEWAJAS, saya mau tanya soal sewa jas.'
    ),

    /*
    |--------------------------------------------------------------------------
    | Google Maps
    |--------------------------------------------------------------------------
    | Ulasan pelanggan ditulis lewat Google Maps, lalu ditampilkan kembali
    | di halaman testimoni website melalui embed peta di bawah ini.
    */
    'google_maps_url' => env(
        'SEWAJAS_GOOGLE_MAPS_URL',
        'https://www.google.com/maps?cid=13969286595119462527'
    ),

    'google_maps_review' => env(
        'SEWAJAS_GOOGLE_MAPS_REVIEW',
        'https://www.google.com/maps?cid=13969286595119462527'
    ),

    'google_maps_embed' => env(
        'SEWAJAS_GOOGLE_MAPS_EMBED',
        'https://maps.google.com/maps?q=Sewa%20Jas%20Tanjungpinang%20Jl.%20Handjoyo%20Putro%20Batu%20IX%20Tanjungpinang&t=&z=16&ie=UTF8&iwloc=&output=embed'
    ),
];
