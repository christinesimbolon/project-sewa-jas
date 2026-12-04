<?php

namespace Database\Seeders;

use App\Models\Jas;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class PantofelSeeder extends Seeder
{
    /** Katalog pantofel: 3 produk dengan total stok 10 buah. */
    public function run(): void
    {
        $kategori = Kategori::firstOrCreate(['nama' => 'Pantofel']);

        $daftarPantofel = [
            1 => [
                'nama' => 'Pantofel Hitam Suede',
                'stok' => 4,
            ],
            2 => [
                'nama' => 'Pantofel Hitam Patent',
                'stok' => 3,
            ],
            3 => [
                'nama' => 'Pantofel Hitam Motif Biru',
                'stok' => 3,
            ],
        ];

        foreach ($daftarPantofel as $nomor => $data) {
            $gambar = "img/pantofel/pantofel{$nomor}.webp";
            $nama = $data['nama'];

            Jas::updateOrCreate(
                ['gambar' => $gambar],
                [
                    'kategori_id' => $kategori->id,
                    'nama' => $nama,
                    'deskripsi' => "{$nama} untuk melengkapi penampilan formalmu. Bersih dan siap pakai. Sewa Rp 45.000 per hari.",
                    'ukuran' => '38,39,40,41,42,43',
                    'harga_sewa' => 45000,
                    'stok' => $data['stok'],
                    'is_aktif' => true,
                ],
            );
        }
    }
}