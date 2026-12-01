<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Kontak WhatsApp
    |--------------------------------------------------------------------------
    | Nomor ditulis dalam format internasional tanpa tanda + dan tanpa spasi.
    */
    'whatsapp' => env('SEWAJAS_WHATSAPP', '628139786718'),

    'whatsapp_text' => env(
        'SEWAJAS_WHATSAPP_TEXT',
        'Halo Admin Sewa Jas Tanjungpinang, saya mau tanya soal sewa jas.'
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
        'https://maps.google.com/maps?q=Batu%20IX%2C%20Perumahan%20Rajawali%20Blok%20B%20Nomor%2004%2C%20Tanjungpinang%2C%20Kepulauan%20Riau&t=&z=16&ie=UTF8&iwloc=&output=embed'
    ),
];
