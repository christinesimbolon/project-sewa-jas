<?php

namespace Database\Seeders;

use App\Models\Jas;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class CelanaRokSeeder extends Seeder
{
    /**
     * Katalog celana & rok hitam: Rp 35.000 per hari.
     * Ketersediaan dikonfirmasi via WhatsApp saat checkout.
     * Foto ada di public/img/celana-rok/.
     */
    public function run(): void
    {
        $kategori = Kategori::firstOrCreate(['nama' => 'Celana/Rok']);

        $daftar = [
            'Celana Hitam Pria' => [
                'gambar' => 'img/celana-rok/celana-hitam-pria.webp',
                'stok' => 0,
            ],
            'Celana Hitam Wanita' => [
                'gambar' => 'img/celana-rok/celana-hitam-wanita.webp',
                'stok' => 0,
            ],
            'Rok Pendek Wanita' => [
                'gambar' => 'img/celana-rok/rok-pendek-wanita.webp',
                'stok' => 0,
            ],
            'Rok Panjang Wanita' => [
                'gambar' => 'img/celana-rok/rok-panjang-wanita.webp',
                'stok' => 0,
            ],
        ];

        foreach ($daftar as $nama => $data) {
            $gambar = $data['gambar'];

            Jas::updateOrCreate(
                ['nama' => $nama],
                [
                    'kategori_id' => $kategori->id,
                    'deskripsi' => "{$nama} untuk acara formal. Bersih, disetrika rapi, dan siap pakai. Sewa Rp 35.000 per hari, tersedia ukuran S sampai XXL. Ukuran XL ke atas tambah Rp 10.000.",
                    'ukuran' => 'S,M,L,XL,XXL,XXXL',
                    'harga_sewa' => 35000,
                    'stok' => $data['stok'],
                    'gambar' => file_exists(public_path($gambar)) ? $gambar : null,
                    'is_aktif' => true,
                ],
            );
        }
    }
}