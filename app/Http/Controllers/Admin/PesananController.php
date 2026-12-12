<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Services\EformSheetWriter;
use App\Services\SinkronOtomatis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PesananController extends Controller
{
    use SinkronOtomatis;

    public function index(Request $request): View
    {
        $status = $request->input('status');

        $pesanan = Pesanan::with(['user', 'jas', 'pembayaran'])
            ->when(in_array($status, StatusPesanan::values(), true), fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = $request->string('q')->trim()->toString();
                $q->where(function ($w) use ($cari) {
                    $w->where('kode_pesanan', 'like', "%{$cari}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$cari}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.pesanan.index', compact('pesanan'));
    }

    public function show(Pesanan $pesanan): View
    {
        $pesanan->load(['user', 'jas.kategori', 'pembayaran.verifikator', 'admin']);

        return view('admin.pesanan.show', compact('pesanan'));
    }

    public function kirim(Pesanan $pesanan, EformSheetWriter $writer): RedirectResponse
    {
        if ($pesanan->status !== StatusPesanan::Disetujui) {
            return back()->with('error', 'Hanya pesanan yang pembayarannya sudah disetujui yang dapat dikirim.');
        }

        $pesanan->update([
            'status' => StatusPesanan::Dikirim,
            'admin_id' => auth()->id(),
        ]);

        return $this->sinkronKeSheet($writer, 'Pesanan ditandai sedang disewa/dikirim.');
    }

    public function selesai(Request $request, Pesanan $pesanan, EformSheetWriter $writer): RedirectResponse
    {
        $request->validate([
            'tanggal_dikembalikan' => [
                'nullable',
                'date',
                'after_or_equal:'.$pesanan->tanggal_mulai->toDateString(),
                'before_or_equal:today',
            ],
        ], [
            'tanggal_dikembalikan.date' => 'Tanggal pengembalian tidak valid.',
            'tanggal_dikembalikan.after_or_equal' => 'Tanggal pengembalian tidak boleh sebelum tanggal mulai sewa.',
            'tanggal_dikembalikan.before_or_equal' => 'Tanggal pengembalian tidak boleh melewati hari ini.',
        ]);

        $tanggalKembali = $request->filled('tanggal_dikembalikan')
            ? Carbon::parse($request->input('tanggal_dikembalikan'))
            : today();

        $berhasil = DB::transaction(function () use ($pesanan, $tanggalKembali) {
            $pesanan = Pesanan::whereKey($pesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pesanan->status !== StatusPesanan::Dikirim || $pesanan->denda_dihitung_pada !== null) {
                return false;
            }

            $pesanan->admin_id = auth()->id();
            $pesanan->catatPengembalian($tanggalKembali);

            if (! $pesanan->jas->tanpaStok()) {
                $pesanan->jas()->increment('stok', $pesanan->jumlah);
            }

            return true;
        });

        if (! $berhasil) {
            return back()->with('error', 'Pesanan ini sudah diproses atau belum bisa diselesaikan.');
        }

        $pesanan->refresh();
        $denda = (int) $pesanan->total_denda;
        $rincianDenda = $denda > 0
            ? "Denda keterlambatan {$pesanan->hari_terlambat} hari: Rp ".number_format($denda, 0, ',', '.').'.'
            : 'Dikembalikan tepat waktu, denda Rp 0.';

        try {
            $writer->kembali($pesanan);
            $writer->sinkron();
        } catch (\Throwable $e) {
            return back()
                ->with('sukses', 'Pesanan selesai, stok jas dikembalikan. '.$rincianDenda)
                ->with('error', 'Gagal mencatat pengembalian ke spreadsheet: '.$e->getMessage());
        }

        return back()->with('sukses', 'Pesanan selesai, stok jas dikembalikan, dan pengembalian sudah dicatat ke spreadsheet. '.$rincianDenda);
    }

    public function batal(Pesanan $pesanan, EformSheetWriter $writer): RedirectResponse
    {
        $berhasil = DB::transaction(function () use ($pesanan) {
            $pesanan = Pesanan::whereKey($pesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $pesanan->status->bisaDibatalkan()) {
                return false;
            }

            $pesanan->load('pembayaran');

            $pesanan->update([
                'status' => StatusPesanan::Dibatalkan,
                'admin_id' => auth()->id(),
            ]);

            if ($pesanan->pembayaran && $pesanan->pembayaran->status === StatusPembayaran::Pending) {
                $pesanan->pembayaran->update([
                    'status' => StatusPembayaran::Ditolak,
                    'catatan_admin' => 'Pesanan dibatalkan oleh admin.',
                    'diverifikasi_oleh' => auth()->id(),
                    'tanggal_verifikasi' => now(),
                ]);
            }

            if (! $pesanan->jas->tanpaStok()) {
                $pesanan->jas()->increment('stok', $pesanan->jumlah);
            }

            return true;
        });

        if (! $berhasil) {
            return back()->with('error', 'Pesanan ini sudah diproses dan tidak dapat dibatalkan.');
        }

        return $this->sinkronKeSheet($writer, 'Pesanan dibatalkan dan stok dikembalikan.');
    }
}