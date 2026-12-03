<?php

namespace Database\Seeders;

use App\Enums\MetodePembayaran;
use App\Enums\Role;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Jas;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Testimoni;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin PW Sewa Jas',
            'email' => 'admin@sewajas.test',
            'password' => 'admin12345',
            'role' => Role::Admin,
            'nomor_hp' => '081234567890',
        ]);

        $budi = User::create([
            'name' => 'Budi Santoso',
            'email' => 'user@sewajas.test',
            'password' => 'user12345',
            'role' => Role::Customer,
            'nomor_hp' => '081200000001',
        ]);

        $siti = User::create([
            'name' => 'Siti Rahma',
            'email' => 'siti@sewajas.test',
            'password' => 'user12345',
            'role' => Role::Customer,
            'nomor_hp' => '081200000002',
        ]);

        $formal = Kategori::create(['nama' => 'Jas Formal']);
        $vest = Kategori::create(['nama' => 'Vest']);
        $dasi = Kategori::create(['nama' => 'Dasi']);

        $jas = collect([
            [
                'kategori_id' => $formal->id,
                'nama' => 'Jas Hitam Best Seller',
                'deskripsi' => 'Jas hitam best seller dengan potongan rapi dan bahan nyaman. Harga atasan Rp 40.000, satu set dengan bawahan Rp 65.000. Tersedia ukuran S sampai XXL.',
                'ukuran' => 'S,M,L,XL,XXL',
                'harga_sewa' => 40000,
                'stok' => 10,
                'gambar' => 'img/jas/jas-hitam.jpg',
            ],
            [
                'kategori_id' => $formal->id,
                'nama' => 'Jas Maroon',
                'deskripsi' => 'Jas maroon yang elegan untuk pesta dan acara formal. Harga atasan Rp 45.000, satu set dengan bawahan Rp 65.000. Tersedia ukuran S sampai XXL.',
                'ukuran' => 'S,M,L,XL,XXL',
                'harga_sewa' => 45000,
                'stok' => 8,
                'gambar' => 'img/jas/jas-maroon.jpg',
            ],
            [
                'kategori_id' => $formal->id,
                'nama' => 'Jas Navy Best Seller',
                'deskripsi' => 'Jas navy best seller yang modern dan mudah dipadukan. Harga atasan Rp 45.000, satu set dengan bawahan Rp 65.000. Tersedia ukuran S sampai XXL.',
                'ukuran' => 'S,M,L,XL,XXL',
                'harga_sewa' => 45000,
                'stok' => 8,
                'gambar' => 'img/jas/jas-navy.jpg',
            ],
            [
                'kategori_id' => $vest->id,
                'nama' => 'Vest Formal',
                'deskripsi' => 'Vest formal untuk melengkapi penampilan jas atau kemeja. Tersedia beberapa warna netral, bersih dan siap pakai. Ukuran XL ke atas dikenakan tambahan Rp 10.000.',
                'ukuran' => 'S,M,L,XL,XXL',
                'harga_sewa' => 30000,
                'stok' => 10,
                'gambar' => 'img/jas/vest-hitam.jpg',
            ],
            [
                'kategori_id' => $dasi->id,
                'nama' => 'Dasi Polos',
                'deskripsi' => 'Dasi polos dengan warna netral untuk acara formal maupun semi-formal. Bisa disewa terpisah atau bersama jas.',
                'ukuran' => 'All Size',
                'harga_sewa' => 10000,
                'stok' => 20,
                'gambar' => 'img/jas/dasi-polos.jpg',
            ],
            [
                'kategori_id' => $dasi->id,
                'nama' => 'Dasi Bermotif',
                'deskripsi' => 'Dasi bermotif untuk menambah aksen pada penampilanmu. Cocok untuk pesta, wisuda, dan photoshoot.',
                'ukuran' => 'All Size',
                'harga_sewa' => 12000,
                'stok' => 20,
                'gambar' => 'img/jas/dasi-bermotif.jpg',
            ],
            [
                'kategori_id' => $formal->id,
                'nama' => 'Jas Cream Best Seller',
                'deskripsi' => 'Jas cream best seller dengan potongan rapi dan warna netral yang mudah dipadukan. Harga atasan Rp 45.000, satu set dengan bawahan Rp 65.000. Tersedia ukuran S sampai XXL.',
                'ukuran' => 'S,M,L,XL,XXL',
                'harga_sewa' => 45000,
                'stok' => 6,
                'gambar' => 'img/jas/jas-cream.jpg',
            ],
        ])->map(fn ($data) => Jas::create($data));

        // ===== Contoh pesanan untuk mengisi dashboard & laporan =====
        $buatPesanan = function (
            User $user,
            Jas $item,
            StatusPesanan $status,
            Carbon $mulai,
            int $jumlah,
            string $ukuran,
            ?StatusPembayaran $statusBayar = null,
            ?MetodePembayaran $metode = null,
        ) use ($admin) {
            $selesai = $mulai->copy()->addDays(2);

            $pesanan = Pesanan::create([
                'user_id' => $user->id,
                'jas_id' => $item->id,
                'admin_id' => in_array($status, [StatusPesanan::Disetujui, StatusPesanan::Dikirim, StatusPesanan::Selesai], true) ? $admin->id : null,
                'tanggal_pesan' => $mulai->copy()->subDays(2),
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai,
                'tanggal_dikembalikan' => $status === StatusPesanan::Selesai ? $selesai : null,
                'ukuran' => $ukuran,
                'jumlah' => $jumlah,
                'total_harga' => $item->harga_sewa * $jumlah * 2,
                'status' => $status,
                'catatan' => null,
            ]);

            if ($statusBayar) {
                Pembayaran::create([
                    'pesanan_id' => $pesanan->id,
                    'metode' => $metode ?? MetodePembayaran::Transfer,
                    'bukti_pembayaran' => null,
                    'status' => $statusBayar,
                    'tanggal_bayar' => $mulai->copy()->subDay(),
                    'tanggal_verifikasi' => $statusBayar === StatusPembayaran::Diverifikasi ? $mulai->copy()->subDay() : null,
                    'diverifikasi_oleh' => $statusBayar === StatusPembayaran::Diverifikasi ? $admin->id : null,
                    'catatan_admin' => $statusBayar === StatusPembayaran::Ditolak ? 'Bukti transfer tidak terbaca, silakan unggah ulang.' : null,
                ]);
            }

            return $pesanan;
        };

        $selesai1 = $buatPesanan($budi, $jas[2], StatusPesanan::Selesai, now()->subDays(20), 1, 'L', StatusPembayaran::Diverifikasi);
        $selesai2 = $buatPesanan($budi, $jas[4], StatusPesanan::Selesai, now()->subDays(12), 1, 'M', StatusPembayaran::Diverifikasi);

        $buatPesanan($budi, $jas[0], StatusPesanan::Dikirim, now()->subDay(), 1, 'L', StatusPembayaran::Diverifikasi);
        $buatPesanan($budi, $jas[4], StatusPesanan::Pending, now()->addDays(3), 1, 'M', StatusPembayaran::Pending);
        $buatPesanan($siti, $jas[1], StatusPesanan::Disetujui, now()->addDays(5), 1, 'S', StatusPembayaran::Diverifikasi);
        $buatPesanan($siti, $jas[5], StatusPesanan::Pending, now()->addDays(7), 1, 'L');
        $buatPesanan($siti, $jas[3], StatusPesanan::Dibatalkan, now()->subDays(5), 1, 'M', StatusPembayaran::Ditolak);

        Testimoni::create([
            'user_id' => $budi->id,
            'jas_id' => $selesai1->jas_id,
            'rating' => 5,
            'komentar' => 'Jasnya rapi, wangi, dan ukurannya pas. Adminnya juga ramah saat pengambilan.',
        ]);

        Testimoni::create([
            'user_id' => $budi->id,
            'jas_id' => $selesai2->jas_id,
            'rating' => 4,
            'komentar' => 'Bahan nyaman dipakai seharian. Proses sewa cepat dan tidak ribet.',
        ]);

        $this->call(KemejaSeeder::class);
        $this->call(PantofelSeeder::class);
    }
}
