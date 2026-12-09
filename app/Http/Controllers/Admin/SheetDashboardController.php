<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

        try {
            $data = $reader->ambil();
            $rows = $data['rows']->map(function ($r) {
                $ambil = $this->parseTanggal($r['ambil'] ?? null);
                $kembali = $this->parseTanggal($r['kembali'] ?? null);

                $r['ambil_fmt'] = $ambil?->locale('id')->translatedFormat('l, d F Y') ?: '-';
                $r['kembali_fmt'] = $kembali?->locale('id')->translatedFormat('l, d F Y') ?: '-';
                $r['jam_fmt'] = $this->jam($r['jam'] ?? null);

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

        $bestSeller = $difilter
            ->flatMap(fn ($r) => array_map('trim', explode(',', (string) ($r['itemsTxt'] ?? ''))))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(6);

        $waUrl = function ($hp, $nama, $produk) {
            $nomor = preg_replace('/\D+/', '', (string) $hp) ?: '';
            if (str_starts_with($nomor, '0')) {
                $nomor = '62'.substr($nomor, 1);
            } elseif (str_starts_with($nomor, '8')) {
                $nomor = '62'.$nomor;
            }
            $pesan = 'Halo Kak '.$nama.', ini MinJas Sewa Jas Tanjungpinang. Pesanan '.$produk.' mohon dikonfirmasi ya.';

            return 'https://wa.me/'.$nomor.'?text='.rawurlencode($pesan);
        };

        return view('admin.sheet-dashboard', compact(
            'rows',
            'difilter',
            'cfg',
            'error',
            'awal',
            'akhir',
            'pendapatan',
            'belum',
            'bestSeller',
            'waUrl',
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
