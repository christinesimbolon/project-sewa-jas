<?php

namespace App\Support;

use App\Enums\MetodePembayaran;
use App\Enums\Role;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Support\Carbon;

class EksporData
{
    /**
     * @return array{kolom: array<int, string>, baris: iterable<int, array<int, string|int|null>>}
     */
    public function pesanan(?string $status = null, ?string $cari = null): array
    {
        $query = Pesanan::with(['user', 'jas.kategori', 'pembayaran'])
            ->when(in_array($status, StatusPesanan::values(), true), fn ($q) => $q->where('status', $status))
            ->when(filled($cari), function ($q) use ($cari) {
                $q->where(function ($w) use ($cari) {
                    $w->where('kode_pesanan', 'like', "%{$cari}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$cari}%"));
                });
            })
            ->orderBy('tanggal_pesan')
            ->orderBy('id');

        $kolom = [
            'Kode Pesanan', 'Tanggal Pesan', 'Nama Pelanggan', 'Email', 'No. HP',
            'Jas', 'Kategori', 'Ukuran', 'Jumlah', 'Tanggal Mulai', 'Tanggal Selesai',
            'Lama Sewa (hari)', 'Total Harga', 'Status Pesanan', 'Metode Pembayaran',
            'Status Pembayaran', 'Tanggal Bayar', 'Tanggal Verifikasi', 'Catatan',
        ];

        $baris = $query->lazy(200)->map(fn (Pesanan $p) => [
            $p->kode_pesanan,
            $p->tanggal_pesan?->format('d/m/Y'),
            $p->user->name,
            $p->user->email,
            $p->user->nomor_hp ?? '-',
            $p->jas->nama,
            $p->jas->kategori?->nama ?? '-',
            $p->ukuran,
            $p->jumlah,
            $p->tanggal_mulai?->format('d/m/Y'),
            $p->tanggal_selesai?->format('d/m/Y'),
            $p->lama_sewa,
            $p->total_harga,
            $p->status_tampil,
            $p->pembayaran?->metode?->label() ?? '-',
            $p->pembayaran?->status?->label() ?? 'Belum bayar',
            $p->pembayaran?->tanggal_bayar?->format('d/m/Y H:i') ?? '-',
            $p->pembayaran?->tanggal_verifikasi?->format('d/m/Y H:i') ?? '-',
            $p->catatan ?? '-',
        ]);

        return compact('kolom', 'baris');
    }

    /**
     * @return array{kolom: array<int, string>, baris: iterable<int, array<int, string|int|null>>}
     */
    public function pengguna(?string $cari = null): array
    {
        $query = User::where('role', Role::Customer)
            ->withCount('pesanan')
            ->withSum('pesanan', 'total_harga')
            ->when(filled($cari), function ($q) use ($cari) {
                $q->where(fn ($w) => $w->where('name', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%")
                    ->orWhere('nomor_hp', 'like', "%{$cari}%"));
            })
            ->latest();

        $kolom = [
            'Nama', 'Email', 'No. HP', 'Role', 'Jumlah Pesanan',
            'Total Belanja', 'Terdaftar',
        ];

        $baris = $query->lazy(200)->map(fn (User $user) => [
            $user->name,
            $user->email,
            $user->nomor_hp ?? '-',
            $user->role->label(),
            $user->pesanan_count,
            (int) ($user->pesanan_sum_total_harga ?? 0),
            $user->created_at?->format('d/m/Y H:i'),
        ]);

        return compact('kolom', 'baris');
    }

    /**
     * @return array{kolom: array<int, string>, baris: iterable<int, array<int, string|int|null>>}
     */
    public function pembayaran(?string $metode = null, ?string $status = null): array
    {
        $statusValid = array_map(fn (StatusPembayaran $item) => $item->value, StatusPembayaran::cases());

        $query = Pembayaran::with(['pesanan.user', 'pesanan.jas', 'verifikator'])
            ->when(in_array($metode, MetodePembayaran::values(), true), fn ($q) => $q->where('metode', $metode))
            ->when(in_array($status, $statusValid, true), fn ($q) => $q->where('status', $status))
            ->latest('tanggal_bayar')
            ->latest('id');

        $kolom = [
            'Kode Pesanan', 'Nama Pelanggan', 'Email', 'No. HP', 'Jas', 'Ukuran',
            'Jumlah', 'Total Harga', 'Metode', 'Status Pembayaran', 'Tanggal Bayar',
            'Tanggal Verifikasi', 'Diverifikasi Oleh', 'Catatan Admin',
        ];

        $baris = $query->lazy(200)->map(fn (Pembayaran $p) => [
            $p->pesanan->kode_pesanan,
            $p->pesanan->user->name,
            $p->pesanan->user->email,
            $p->pesanan->user->nomor_hp ?? '-',
            $p->pesanan->jas->nama,
            $p->pesanan->ukuran,
            $p->pesanan->jumlah,
            $p->pesanan->total_harga,
            $p->metode->label(),
            $p->status->label(),
            $p->tanggal_bayar?->format('d/m/Y H:i') ?? '-',
            $p->tanggal_verifikasi?->format('d/m/Y H:i') ?? '-',
            $p->verifikator?->name ?? '-',
            $p->catatan_admin ?? '-',
        ]);

        return compact('kolom', 'baris');
    }

    /**
     * @return array{kolom: array<int, string>, baris: iterable<int, array<int, string|int|null>>}
     */
    public function laporan(Carbon $awal, Carbon $akhir): array
    {
        $query = Pesanan::with(['user', 'jas.kategori', 'pembayaran'])
            ->whereBetween('tanggal_pesan', [$awal->toDateString(), $akhir->toDateString()])
            ->orderBy('tanggal_pesan')
            ->orderBy('id');

        $kolom = [
            'Tanggal Pesan', 'Kode Pesanan', 'Nama Pelanggan', 'Email', 'No. HP',
            'Jas', 'Kategori', 'Ukuran', 'Jumlah', 'Tanggal Mulai', 'Tanggal Selesai',
            'Total Harga', 'Metode', 'Status Pembayaran', 'Status Pesanan',
        ];

        $baris = $query->lazy(200)->map(fn (Pesanan $p) => [
            $p->tanggal_pesan?->format('d/m/Y'),
            $p->kode_pesanan,
            $p->user->name,
            $p->user->email,
            $p->user->nomor_hp ?? '-',
            $p->jas->nama,
            $p->jas->kategori?->nama ?? '-',
            $p->ukuran,
            $p->jumlah,
            $p->tanggal_mulai?->format('d/m/Y'),
            $p->tanggal_selesai?->format('d/m/Y'),
            $p->total_harga,
            $p->pembayaran?->metode?->label() ?? '-',
            $p->pembayaran?->status?->label() ?? 'Belum bayar',
            $p->status_tampil,
        ]);

        return compact('kolom', 'baris');
    }
}
