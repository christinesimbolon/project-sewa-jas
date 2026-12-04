<?php

namespace Database\Seeders;

use App\Models\Jas;
use Illuminate\Database\Seeder;

class BersihkanKatalogLamaSeeder extends Seeder
{
    /**
     * Menghapus 3 produk lama yang diganti koleksi baru (vest & dasi per warna).
     * Aman dijalankan di database yang sudah berisi data:
     *   php artisan db:seed --class=BersihkanKatalogLamaSeeder
     *
     * Produk yang sudah pernah dipesan tidak dihapus (supaya riwayat pesanan
     * tetap utuh), tetapi dinonaktifkan sehingga hilang dari katalog.
     */
    public function run(): void
    {
        $nama = ['Vest Formal', 'Dasi Polos', 'Dasi Bermotif'];

        Jas::whereIn('nama', $nama)->get()->each(function (Jas $jas) {
            if ($jas->pesanan()->exists()) {
                $jas->update(['is_aktif' => false]);

                return;
            }

            $jas->delete();
        });
    }
}