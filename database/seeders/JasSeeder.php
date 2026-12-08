<?php

namespace Database\Seeders;

use App\Models\Jas;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class JasSeeder extends Seeder
{
    /** Katalog jas formal dengan total stok 50 buah. */
    public function run(): void
    {
        $kategori = Kategori::firstOrCreate([
            'nama' => 'Jas Formal',
        ]);

        $daftarJas = [
            [
                'nama' => 'Jas Hitam Best Seller',
                'gambar' => 'img/jas/jas-hitam.jpg',
                'harga' => 40000,
                'stok' => 35,
            ],
            [
                'nama' => 'Jas Maroon',
                'gambar' => 'img/jas/jas-maroon.jpg',
                'harga' => 45000,
                'stok' => 5,
            ],
            [
                'nama' => 'Jas Navy Best Seller',
                'gambar' => 'img/jas/jas-navy.jpg',
                'harga' => 45000,
                'stok' => 5,
            ],
            [
                'nama' => 'Jas Cream Best Seller',
                'gambar' => 'img/jas/jas-cream.jpg',
                'harga' => 45000,
                'stok' => 5,
            ],
        ];

        foreach ($daftarJas as $data) {
            Jas::updateOrCreate(
                ['gambar' => $data['gambar']],
                [
                    'kategori_id' => $kategori->id,
                    'nama' => $data['nama'],
                    'deskripsi' => "{$data['nama']} dengan potongan rapi dan bahan nyaman untuk acara formal. Harga sewa per hari Rp " . number_format($data['harga'], 0, ',', '.') . ". Tersedia ukuran S sampai XXL.",
                    'ukuran' => 'S,M,L,XL,XXL,XXXL',
                    'harga_sewa' => $data['harga'],
                    'stok' => $data['stok'],
                    'is_aktif' => true,
                ],
            );
        }
    }
}