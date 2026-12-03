<?php

namespace Database\Seeders;

use App\Models\Jas;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class PantofelSeeder extends Seeder
{
    /** Katalog pantofel: 3 produk dengan harga Rp 45.000 per hari, tanpa stok. */
    public function run(): void
    {
        $kategori = Kategori::firstOrCreate(['nama' => 'Pantofel']);

        $daftarPantofel = [
            1 => 'Pantofel Hitam Suede',
            2 => 'Pantofel Hitam Patent',
            3 => 'Pantofel Hitam Motif Biru',
        ];

        foreach ($daftarPantofel as $nomor => $nama) {
            $gambar = "img/pantofel/pantofel{$nomor}.webp";

            Jas::updateOrCreate(
                ['gambar' => $gambar],
                [
                    'kategori_id' => $kategori->id,
                    'nama' => $nama,
                    'deskripsi' => "{$nama} untuk melengkapi penampilan formalmu. Bersih dan siap pakai. Sewa Rp 45.000 per hari.",
                    'ukuran' => '38,39,40,41,42,43',
                    'harga_sewa' => 45000,
                    'stok' => 0,
                    'is_aktif' => true,
                ],
            );
        }
    }
}
