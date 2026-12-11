<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\TestimoniManual;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun admin resmi Sewa Jas Tanjungpinang
        User::updateOrCreate(
            ['email' => 'sewajas.tanjungpinang@gmail.com'],
            [
                'name' => 'Admin Sewa Jas',
                'password' => Hash::make('@dminwebsite123'),
                'role' => Role::Admin,
                'nomor_hp' => '081234567890',
            ]
        );

        // Hapus akun admin demo lama supaya tidak bisa dipakai.
        User::where('email', 'admin@sewajas.test')->delete();

        // Menjalankan seluruh seeder katalog
        $this->call([
            JasSeeder::class,
            KemejaSeeder::class,
            PantofelSeeder::class,
            VestSeeder::class,
            DasiSeeder::class,
            BrossSeeder::class,
            CelanaRokSeeder::class,
            BersihkanKatalogLamaSeeder::class,
            PengeluaranSeeder::class,
        ]);

        // Testimoni manual dari ulasan Google Maps
        $daftarTestimoni = [
            [
                'nama' => 'Firman Ramdhani',
                'rating' => 5,
                'komentar' => 'Ga nyesel deh sewa disini, bakal jadi langganan. Dari admin dan pelayanannya pun ramah, banyak pilihan juga, bisa dicoba dulu baru dikeep, semua size readyy, kerenn! saran bgt si sewa disini aja karna harganya juga buat dompet para remaja ✌🏻',
            ],
            [
                'nama' => 'Muhammad Alif',
                'rating' => 5,
                'komentar' => 'Jas nya bagus, nyaman di pake dan ada semua size juga.',
            ],
            [
                'nama' => 'vicko yelickho',
                'rating' => 5,
                'komentar' => 'Tempatnya nyaman, koleksi jasnya juga banyak. Adminnya ramah dan ngebantu banget buat milih ukuran yang pas. Jasnya bersih, rapi, dan harganya masih worth it. Recommended banget sih 😁',
            ],
            [
                'nama' => 'Fadilla Madani',
                'rating' => 5,
                'komentar' => 'Jujur ngebantu bangett sewajas tanjungpinang ini, soalnya emg agak susah cari sewa jas yg lengkap di pinang. Lengkap, sepatu ada, dasi, kemeja, jas, celana. Bahkan ada yg one set sekaligus. Jangan ragu, terpercaya dan terjangkau harganya 👍🏻👍🏻',
            ],
            [
                'nama' => 'Aliva Jesika',
                'rating' => 5,
                'komentar' => 'Ga nyangka dateng ke toko mungil ini ternyata pilihan jas nya lengkap bangett, sampe ke dasi dan pantofel juga ada! Rekomen dehh buat yg nyari jas 😍',
            ],
        ];

        foreach ($daftarTestimoni as $data) {
            TestimoniManual::updateOrCreate(
                [
                    'nama' => $data['nama'],
                    'komentar' => $data['komentar'],
                ],
                [
                    'rating' => $data['rating'],
                    'jas' => null,
                    'tanggal' => now()->subMonths(3)->toDateString(),
                ]
            );
        }
    }
}