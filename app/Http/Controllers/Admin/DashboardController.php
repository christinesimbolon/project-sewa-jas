<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Models\Jas;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $bulanDefault = now()->subMonth()->startOfMonth();
        $awal = $bulanDefault->copy()->startOfMonth();
        $akhir = $bulanDefault->copy()->endOfMonth();

        if ($request->filled('bulan') && preg_match('/^\d{4}-\d{2}$/', $request->input('bulan')) === 1) {
            $bulan = Carbon::createFromFormat('Y-m', $request->input('bulan'))->startOfMonth();
            $awal = $bulan->copy()->startOfMonth();
            $akhir = $bulan->copy()->endOfMonth();
        }

        if ($request->filled('dari')) {
            $awal = Carbon::parse($request->input('dari'))->startOfDay();
        }

        if ($request->filled('sampai')) {
            $akhir = Carbon::parse($request->input('sampai'))->endOfDay();
        }

        $pendapatan = Pesanan::whereHas('pembayaran', fn ($q) => $q->where('status', StatusPembayaran::Diverifikasi))
            ->whereBetween('tanggal_pesan', [$awal->toDateString(), $akhir->toDateString()])
            ->sum('total_harga');

        $pengeluaran = Pengeluaran::whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->sum('jumlah');

        $belumDikembalikan = Pesanan::with(['user', 'jas'])
            ->where('status', StatusPesanan::Dikirim)
            ->orderBy('tanggal_selesai')
            ->get()
            ->map(function (Pesanan $p) {
                $p->telat = max(0, (int) now()->startOfDay()->diffInDays($p->tanggal_selesai->copy()->startOfDay(), false));
                $p->wa_url = $this->waUrl($p->user->nomor_hp, $p);

                return $p;
            });

        $labelBulanan = collect(range(5, 0))
            ->map(fn ($i) => now()->startOfMonth()->subMonths($i))
            ->mapWithKeys(fn ($bulan) => [$bulan->format('Y-m') => $bulan->translatedFormat('M')]);

        $pendapatanBulanan = Pesanan::whereHas('pembayaran', fn ($q) => $q->where('status', StatusPembayaran::Diverifikasi))
            ->where('tanggal_pesan', '>=', now()->startOfMonth()->subMonths(5))
            ->get()
            ->groupBy(fn (Pesanan $p) => $p->tanggal_pesan->format('Y-m'))
            ->map(fn ($items) => $items->sum('total_harga'));

        $pengeluaranBulanan = Pengeluaran::where('tanggal', '>=', now()->startOfMonth()->subMonths(5))
            ->get()
            ->groupBy(fn (Pengeluaran $p) => $p->tanggal->format('Y-m'))
            ->map(fn ($items) => $items->sum('jumlah'));

        $nilaiMaks = max(1, (int) $pendapatanBulanan->max(), (int) $pengeluaranBulanan->max());

        $bestSeller = Jas::withCount('pesanan')
            ->orderByDesc('pesanan_count')
            ->take(6)
            ->get();

        $stokProduk = Jas::aktif()->with('kategori')->get()
            ->groupBy(fn (Jas $jas) => $jas->kategori?->nama ?? 'Lainnya')
            ->map(function ($items, $nama) {
                return [
                    'nama' => $nama,
                    'stok' => (int) $items->sum('stok'),
                    'tersedia' => (int) $items->where('stok', '>', 0)->sum('stok'),
                ];
            });

        $disewaPerKategori = Pesanan::where('status', StatusPesanan::Dikirim)
            ->join('jas', 'jas.id', '=', 'pesanan.jas_id')
            ->join('kategori', 'kategori.id', '=', 'jas.kategori_id')
            ->selectRaw('kategori.nama as kategori, SUM(pesanan.jumlah) as total')
            ->groupBy('kategori.nama')
            ->pluck('total', 'kategori');

        $stokProduk = $stokProduk->map(function ($data, $nama) use ($disewaPerKategori) {
            $data['disewa'] = (int) ($disewaPerKategori[$nama] ?? 0);

            return $data;
        });

        $modalAwal = (int) config('sewajas.modal_awal', 1500000);
        $pemasukan = (int) Pesanan::whereHas('pembayaran', fn ($q) => $q->where('status', StatusPembayaran::Diverifikasi))->sum('total_harga');
        $pengeluaranAset = (int) Pengeluaran::whereIn('kategori', ['Inventory', 'Variabel', 'Aset'])->sum('jumlah');

        $bulanOptions = collect(range(11, 0))
            ->map(fn ($i) => now()->startOfMonth()->subMonths($i))
            ->mapWithKeys(fn ($bulan) => [$bulan->format('Y-m') => $bulan->translatedFormat('F Y')]);

        return view('admin.dashboard', compact(
            'awal',
            'akhir',
            'pendapatan',
            'pengeluaran',
            'belumDikembalikan',
            'labelBulanan',
            'pendapatanBulanan',
            'pengeluaranBulanan',
            'nilaiMaks',
            'bestSeller',
            'stokProduk',
            'modalAwal',
            'pemasukan',
            'pengeluaranAset',
            'bulanOptions',
        ));
    }

    private function waUrl(?string $nomor, Pesanan $pesanan): string
    {
        $nomor = preg_replace('/\D+/', '', (string) $nomor) ?: '';
        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }

        $jatuhTempo = $pesanan->tanggal_selesai
            ? $pesanan->tanggal_selesai->locale('id')->translatedFormat('l, d F Y')
            : '-';
        $pesan = \App\Support\PesanWhatsApp::pengembalian(
            (string) $pesanan->user->name,
            (string) $pesanan->jas->nama,
            $jatuhTempo,
            (int) ($pesanan->telat ?? 0),
        );

        return 'https://wa.me/'.$nomor.'?text='.rawurlencode($pesan);
    }
}
