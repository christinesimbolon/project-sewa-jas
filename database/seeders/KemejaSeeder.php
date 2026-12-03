<?php

namespace Database\Seeders;

use App\Models\Jas;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KemejaSeeder extends Seeder
{
    /** Katalog kemeja: 10 produk dengan harga Rp 30.000 per hari. */
    public function run(): void
    {
        $kategori = Kategori::firstOrCreate(['nama' => 'Kemeja']);

        // Nama dibuat deskriptif mengikuti warna/motif pada foto.
        $daftarKemeja = [
            1 => 'Kemeja Maroon Strip',
            2 => 'Kemeja Abu Polos',
            3 => 'Kemeja Cream Strip',
            4 => 'Kemeja Biru Polos',
            5 => 'Kemeja Hitam Polos',
            6 => 'Kemeja Biru Langit Polos',
            7 => 'Kemeja Navy Polos',
            8 => 'Kemeja Biru Royal Polos',
            9 => 'Kemeja Hitam Strip',
            10 => 'Kemeja Strip Brown',
        ];

        foreach ($daftarKemeja as $nomor => $nama) {
            $gambar = "img/kemeja/kemeja{$nomor}.webp";

            Jas::updateOrCreate(
                ['gambar' => $gambar],
                [
                    'kategori_id' => $kategori->id,
                    'nama' => $nama,
                    'deskripsi' => "{$nama} untuk acara formal maupun kasual. Bersih, disetrika rapi, dan siap pakai. Sewa Rp 30.000 per hari, tersedia ukuran S sampai XXL.",
                    'ukuran' => 'S,M,L,XL,XXL',
                    'harga_sewa' => 30000,
                    'stok' => 0,
                    'is_aktif' => true,
                ],
            );
        }
    }
}
