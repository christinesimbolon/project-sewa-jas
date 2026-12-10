<?php

namespace Database\Seeders;

use App\Models\Jas;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class BrossSeeder extends Seeder
{
    /**
     * Katalog bross: Rp 10.000 per hari. Ketersediaan dikonfirmasi via WhatsApp.
     * Foto ada di public/img/bross/bross1.webp.
     */
    public function run(): void
    {
        $kategori = Kategori::firstOrCreate(['nama' => 'Bross']);
        $gambar = 'img/bross/bross1.webp';

        Jas::updateOrCreate(
            ['nama' => 'Bross Jas'],
            [
                'kategori_id' => $kategori->id,
                'deskripsi' => 'Bross untuk mempercantik lapel jas. Bersih dan siap pakai. Sewa Rp 10.000 per hari.',
                'ukuran' => 'All Size',
                'harga_sewa' => 10000,
                'stok' => 0,
                'gambar' => file_exists(public_path($gambar)) ? $gambar : null,
                'is_aktif' => true,
            ],
        );
    }
}