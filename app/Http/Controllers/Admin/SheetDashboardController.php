<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jas;
use App\Models\Pengeluaran;
use App\Models\Pesanan;
use App\Services\EformSheetReader;
use App\Services\EformSheetWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SheetDashboardController extends Controller
{
    public function index(Request $request, EformSheetReader $reader): View
    {
        $error = null;
        $rows = collect();
        $cfg = [];
        $hariIni = now()->startOfDay();

        try {
            $data = $reader->ambil();
            $rows = $data['rows']->map(function ($r) use ($hariIni) {
                $ambil = $this->parseTanggal($r['ambil'] ?? null);
                $kembali = $this->parseTanggal($r['kembali'] ?? $r['tanggal_selesai'] ?? null);

                $r['ambil_fmt'] = $ambil?->locale('id')->translatedFormat('l, d F Y') ?: '-';
                $r['kembali_fmt'] = $kembali?->locale('id')->translatedFormat('l, d F Y') ?: '-';
                $r['jam_fmt'] = $this->jam($r['jam'] ?? null);
                $r['telat'] = $this->hariTerlambat($kembali, $r['status'] ?? 'disewa', $hariIni);

                return $r;
            });
            $cfg = $data['cfg'];
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $awal = $request->filled('dari') ? Carbon::parse($request->input('dari'))->startOfDay() : null;
        $akhir = $request->filled('sampai') ? Carbon::parse($request->input('sampai'))->endOfDay() : null;

        $difilter = $rows->filter(function ($r) use ($awal, $akhir) {
            $tgl = $this->parseTanggal($r['ambil'] ?? $r['dibuat'] ?? null);
            if (! $tgl) {
                return false;
            }
            if ($awal && $tgl->lt($awal)) {
                return false;
            }

            return ! $akhir || $tgl->lte($akhir);
        });

        $pendapatan = (int) $difilter->sum(fn ($r) => (int) ($r['total'] ?? 0));
        $belum = $rows->filter(fn ($r) => ($r['status'] ?? '') !== 'kembali');
        $terlambat = $rows->filter(fn ($r) => ($r['telat'] ?? 0) > 0);

        $bestSeller = $difilter
            ->flatMap(fn ($r) => array_map('trim', explode(',', (string) ($r['itemsTxt'] ?? ''))))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(6);

        $waUrl = function ($hp, $nama, $produk, $jatuhTempo, $telat) {
            $nomor = preg_replace('/\D+/', '', (string) $hp) ?: '';
            if (str_starts_with($nomor, '0')) {
                $nomor = '62'.substr($nomor, 1);
            } elseif (str_starts_with($nomor, '8')) {
                $nomor = '62'.$nomor;
            }
            $pesan = \App\Support\PesanWhatsApp::pengembalian(
                (string) $nama,
                (string) $produk,
                (string) ($jatuhTempo ?: '-'),
                (int) $telat,
            );

            return 'https://wa.me/'.$nomor.'?text='.rawurlencode($pesan);
        };

        $harga = Jas::aktif()->orderBy('nama')->get();

        // Statistik denda keterlambatan dari database pesanan website.
        $pesananTerlambat = Pesanan::with(['user', 'jas', 'pembayaran'])
            ->terlambat()
            ->orderByDesc('tanggal_selesai')
            ->orderBy('id')
            ->get();

        $statistikDenda = [
            'transaksi' => $pesananTerlambat->count(),
            'item' => (int) $pesananTerlambat->sum('jumlah'),
            'total_denda' => (int) Pesanan::sum('total_denda'),
        ];

        return view('admin.sheet-dashboard', compact(
            'rows',
            'difilter',
            'cfg',
            'error',
            'awal',
            'akhir',
            'pendapatan',
            'belum',
            'terlambat',
            'bestSeller',
            'waUrl',
            'harga',
            'pesananTerlambat',
            'statistikDenda',
        ));
    }

    private function jam(mixed $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }

        $teks = preg_replace('/\s*\([^)]*\)\s*$/', '', trim((string) $nilai));
        $waktu = strtotime($teks);

        return $waktu ? date('H:i', $waktu) : '-';
    }

    private function hariTerlambat(?Carbon $jatuhTempo, string $status, Carbon $hariIni): int
    {
        if (! $jatuhTempo || $status === 'kembali' || ! $jatuhTempo->lt($hariIni)) {
            return 0;
        }

        return (int) $jatuhTempo->copy()->startOfDay()->diffInDays($hariIni);
    }

    private function parseTanggal(mixed $nilai): ?Carbon
    {
        if ($nilai instanceof Carbon) {
            return $nilai;
        }
        if ($nilai === null || $nilai === '') {
            return null;
        }

        $teks = preg_replace('/\s*\([^)]*\)\s*$/', '', trim((string) $nilai));
        $waktu = strtotime($teks);

        return $waktu ? Carbon::createFromTimestamp($waktu) : null;
    }

    public function laporan(Request $request, EformSheetReader $reader): View
    {
        $error = null;
        $rows = collect();
        $hariIni = now()->startOfDay();

        try {
            $rows = $reader->ambil()['rows']->map(function ($r) use ($hariIni) {
                $kembali = $this->parseTanggal($r['kembali'] ?? $r['tanggal_selesai'] ?? null);
                $r['kembali_fmt'] = $kembali?->locale('id')->translatedFormat('l, d F Y') ?: '-';
                $r['jam_fmt'] = $this->jam($r['jam'] ?? null);
                $r['telat'] = $this->hariTerlambat($kembali, $r['status'] ?? 'disewa', $hariIni);

                return $r;
            });
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $awal = $request->filled('dari')
            ? Carbon::parse($request->input('dari'))->startOfDay()
            : now()->subMonth()->startOfMonth();
        $akhir = $request->filled('sampai')
            ? Carbon::parse($request->input('sampai'))->endOfDay()
            : now()->subMonth()->endOfMonth();

        $difilter = $rows->filter(function ($r) use ($awal, $akhir) {
            $tgl = $this->parseTanggal($r['ambil'] ?? $r['dibuat'] ?? null);
            if (! $tgl) {
                return false;
            }
            if ($tgl->lt($awal)) {
                return false;
            }

            return $tgl->lte($akhir);
        });

        $pendapatan = (int) $difilter->sum(fn ($r) => (int) ($r['total'] ?? 0));
        $pengeluaran = (int) Pengeluaran::whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])->sum('jumlah');
        $laba = $pendapatan - $pengeluaran;
        $belum = $rows->filter(fn ($r) => ($r['status'] ?? 'disewa') === 'disewa');
        $terlambat = $rows->filter(fn ($r) => ($r['telat'] ?? 0) > 0);

        $pemasukan = (int) $rows->sum(fn ($r) => (int) ($r['total'] ?? 0));
        $pengeluaranSemua = (int) Pengeluaran::sum('jumlah');
        $modal = (int) config('sewajas.modal_awal', 1500000);

        $labelBulanan = collect(range(5, 0))
            ->map(fn ($i) => $akhir->copy()->startOfMonth()->subMonths($i))
            ->mapWithKeys(fn ($b) => [$b->format('Y-m') => $b->translatedFormat('M')]);

        $chart = $labelBulanan->map(function ($label, $key) use ($rows) {
            return [
                'label' => $label,
                'pendapatan' => (int) $rows->filter(function ($r) use ($key) {
                    $t = $this->parseTanggal($r['ambil'] ?? $r['dibuat'] ?? null);

                    return $t && $t->format('Y-m') === $key;
                })->sum(fn ($r) => (int) ($r['total'] ?? 0)),
                'pengeluaran' => (int) Pengeluaran::whereYear('tanggal', substr($key, 0, 4))
                    ->whereMonth('tanggal', substr($key, 5, 2))
                    ->sum('jumlah'),
            ];
        });

        $bestSeller = $rows
            ->flatMap(fn ($r) => array_map('trim', explode(',', (string) ($r['itemsTxt'] ?? ''))))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(6);

        $stok = Jas::aktif()->with('kategori')->get()
            ->map(fn (Jas $j) => [
                'nama' => $j->nama,
                'stok' => (int) $j->stok,
                'disewa' => (int) $belum->filter(fn ($r) => str_contains((string) ($r['itemsTxt'] ?? ''), $j->nama))->count(),
            ]);

        $harga = Jas::aktif()->orderBy('nama')->get();

        return view('admin.laporan-dashboard', compact(
            'rows', 'difilter', 'error', 'awal', 'akhir', 'pendapatan', 'pengeluaran',
            'laba', 'belum', 'terlambat', 'pemasukan', 'pengeluaranSemua', 'modal', 'labelBulanan',
            'chart', 'bestSeller', 'stok', 'harga',
        ));
    }

    public function sinkron(EformSheetWriter $writer): RedirectResponse
    {
        try {
            $jumlah = $writer->sinkron();
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim data database ke spreadsheet: '.$e->getMessage());
        }

        return back()->with('sukses', $jumlah.' data dari database berhasil masuk ke spreadsheet.');
    }
}
