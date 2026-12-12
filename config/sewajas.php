<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Kontak WhatsApp
    |--------------------------------------------------------------------------
    | Nomor ditulis dalam format internasional tanpa tanda + dan tanpa spasi.
    */
    'whatsapp' => env('SEWAJAS_WHATSAPP', '628139786718'),

    /** Email admin resmi yang boleh mengakses dashboard (kosong = tidak dibatasi). */
    'admin_email' => env('SEWAJAS_ADMIN_EMAIL'),

    /** PIN rahasia pemilik, dimasukkan setelah login admin. */
    'admin_pin' => env('SEWAJAS_ADMIN_PIN'),

    'modal_awal' => env('SEWAJAS_MODAL_AWAL', 1500000),

    'google_sheet_id' => env('GOOGLE_SHEET_ID'),
    'google_credentials' => env('GOOGLE_CREDENTIALS', storage_path('app/private/google-credentials.json')),
    'google_dashboard_url' => env('GOOGLE_DASHBOARD_URL'),

    'eform_url' => env('SEWAJAS_EFORM_URL', 'https://sewajastanjungpinang.github.io/sewajastanjungpinang/'),
    'eform_api_url' => env('SEWAJAS_EFORM_API'),
    'eform_pin' => env('SEWAJAS_EFORM_PIN', '1234'),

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

    /*
    |--------------------------------------------------------------------------
    | Google Places API — ulasan otomatis
    |--------------------------------------------------------------------------
    | Isi API key dan Place ID agar ulasan Google Maps diambil otomatis oleh
    | website. Bila keduanya kosong, website memakai testimoni manual dengan
    | rating 4 ke atas supaya bagian testimoni tidak kosong.
    */
    'google_places_api_key' => env('SEWAJAS_GOOGLE_PLACES_API_KEY'),

    'google_place_id' => env('SEWAJAS_GOOGLE_PLACE_ID'),

    'google_place_query' => env(
        'SEWAJAS_GOOGLE_PLACE_QUERY',
        'Sewa Jas Tanjungpinang, Batu IX, Perumahan Rajawali Blok B Nomor 04, Tanjungpinang'
    ),
];
