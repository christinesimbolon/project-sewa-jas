<?php

namespace Database\Seeders;

use App\Models\Jas;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KemejaSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = Kategori::firstOrCreate(['nama' => 'Kemeja']);

        // 10 produk kemeja selain putih.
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
                    'deskripsi' => "{$nama} untuk acara formal maupun kasual. Bersih, disetrika rapi, dan siap pakai.",
                    'ukuran' => 'S,M,L,XL,XXL,XXXL',
                    'harga_sewa' => 30000,
                    'stok' => 1,
                    'is_aktif' => true,
                ],
            );
        }

        // Produk kemeja putih polos.
        Jas::updateOrCreate(
            ['gambar' => 'img/kemeja/kemeja-putih-polos.png'],
            [
                'kategori_id' => $kategori->id,
                'nama' => 'Kemeja Putih Polos',
                'deskripsi' => 'Kemeja putih polos lengan panjang untuk acara formal maupun kasual. Bersih, disetrika rapi, dan siap pakai.',
                'ukuran' => 'S,M,L,XL,XXL,XXXL',
                'harga_sewa' => 30000,
                'stok' => 20,
                'is_aktif' => true,
            ],
        );
    }
}