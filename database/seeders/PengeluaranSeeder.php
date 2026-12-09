<?php

namespace Database\Seeders;

use App\Models\Pengeluaran;
use Illuminate\Database\Seeder;

class PengeluaranSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['tanggal' => '2026-10-01', 'kategori' => 'Inventory', 'keterangan' => 'Beli jas, rok, dll', 'jumlah' => 450000],
            ['tanggal' => '2026-10-01', 'kategori' => 'Variabel', 'keterangan' => 'Plastik', 'jumlah' => 50000],
            ['tanggal' => '2026-10-31', 'kategori' => 'Laundry', 'keterangan' => '-', 'jumlah' => 100000],
        ];

        foreach ($data as $item) {
            Pengeluaran::firstOrCreate(
                ['tanggal' => $item['tanggal'], 'kategori' => $item['kategori'], 'keterangan' => $item['keterangan']],
                ['jumlah' => $item['jumlah']],
            );
        }
    }
}
