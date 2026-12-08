<?php

namespace Database\Seeders;

use App\Models\Jas;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class VestSeeder extends Seeder
{
    /** Katalog vest: 7 produk dengan total stok 35 buah. */
    public function run(): void
    {
        $kategori = Kategori::firstOrCreate(['nama' => 'Vest']);

        $daftarVest = [
            1 => 'Vest Putih Polos',
            2 => 'Vest Cokelat Tweed',
            3 => 'Vest Navy Polos',
            4 => 'Vest Lavender Polos',
            5 => 'Vest Hitam Polos',
            6 => 'Vest Biru Royal',
            7 => 'Vest Abu Tekstur',
        ];

        foreach ($daftarVest as $nomor => $nama) {
            $gambar = "img/vest/vest{$nomor}.webp";

            Jas::updateOrCreate(
                ['gambar' => $gambar],
                [
                    'kategori_id' => $kategori->id,
                    'nama' => $nama,
                    'deskripsi' => "{$nama} untuk melengkapi jas atau kemeja. Bersih, disetrika rapi, dan siap pakai. Sewa Rp 30.000 per hari. Ukuran XL ke atas tambah Rp 10.000.",
                    'ukuran' => 'S,M,L,XL,XXL,XXXL',
                    'harga_sewa' => 30000,
                    'stok' => 5,
                    'is_aktif' => true,
                ],
            );
        }
    }
}