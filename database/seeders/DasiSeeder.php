<?php

namespace Database\Seeders;

use App\Models\Jas;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class DasiSeeder extends Seeder
{
    /** Katalog dasi: 6 produk dengan total stok 50 buah. */
    public function run(): void
    {
        $kategori = Kategori::firstOrCreate(['nama' => 'Dasi']);

        // Satu foto berisi beberapa dasi dengan tema warna/motif yang sama.
        $daftarDasi = [
            1 => [
                'nama' => 'Dasi Polos Hitam, Abu & Biru',
                'stok' => 9,
            ],
            2 => [
                'nama' => 'Dasi Satin Warna Pastel',
                'stok' => 9,
            ],
            3 => [
                'nama' => 'Dasi Polos Maroon & Merah',
                'stok' => 8,
            ],
            4 => [
                'nama' => 'Dasi Motif Garis & Klasik',
                'stok' => 8,
            ],
            5 => [
                'nama' => 'Dasi Motif Kotak & Garis',
                'stok' => 8,
            ],
            6 => [
                'nama' => 'Dasi Motif Zigzag & Paisley',
                'stok' => 8,
            ],
        ];

        foreach ($daftarDasi as $nomor => $data) {
            $gambar = "img/dasi/dasi{$nomor}.webp";
            $nama = $data['nama'];

            Jas::updateOrCreate(
                ['gambar' => $gambar],
                [
                    'kategori_id' => $kategori->id,
                    'nama' => $nama,
                    'deskripsi' => "{$nama} untuk acara formal maupun semi-formal. Bersih dan siap pakai. Sewa Rp 10.000 per hari. Bisa disewa terpisah atau bersama jas.",
                    'ukuran' => 'All Size',
                    'harga_sewa' => 10000,
                    'stok' => $data['stok'],
                    'is_aktif' => true,
                ],
            );
        }
    }
}