<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TolakPembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\EformSheetWriter;
use App\Services\SinkronOtomatis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerifikasiController extends Controller
{
    use SinkronOtomatis;

    public function index(Request $request): View
    {
        $pembayaran = Pembayaran::with(['pesanan.user', 'pesanan.jas'])
            ->where('status', StatusPembayaran::Pending)
            ->when($request->filled('metode'), fn ($q) => $q->where('metode', $request->input('metode')))
            ->oldest('tanggal_bayar')
            ->paginate(10)
            ->withQueryString();

        return view('admin.verifikasi', compact('pembayaran'));
    }

    public function setujui(Pembayaran $pembayaran, EformSheetWriter $writer): RedirectResponse
    {
        $berhasil = DB::transaction(function () use ($pembayaran) {
            $pembayaran = Pembayaran::whereKey($pembayaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pembayaran->status !== StatusPembayaran::Pending) {
                return false;
            }

            $pesanan = Pesanan::whereKey($pembayaran->pesanan_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pesanan->status !== StatusPesanan::Pending) {
                return false;
            }

            $pembayaran->update([
                'status' => StatusPembayaran::Diverifikasi,
                'tanggal_verifikasi' => now(),
                'diverifikasi_oleh' => auth()->id(),
            ]);

            $pesanan->update([
                'status' => StatusPesanan::Disetujui,
                'admin_id' => auth()->id(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return back()->with('error', 'Pembayaran atau pesanan ini sudah diproses.');
        }

        return $this->sinkronKeSheet($writer, 'Pembayaran berhasil diverifikasi. Pesanan siap diserahkan.');
    }

    public function tolak(TolakPembayaranRequest $request, Pembayaran $pembayaran, EformSheetWriter $writer): RedirectResponse
    {
        $berhasil = DB::transaction(function () use ($request, $pembayaran) {
            $pembayaran = Pembayaran::whereKey($pembayaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pembayaran->status !== StatusPembayaran::Pending) {
                return false;
            }

            $pesanan = Pesanan::whereKey($pembayaran->pesanan_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pesanan->status !== StatusPesanan::Pending) {
                return false;
            }

            $pembayaran->update([
                'status' => StatusPembayaran::Ditolak,
                'catatan_admin' => $request->string('catatan_admin')->trim()->toString(),
                'tanggal_verifikasi' => now(),
                'diverifikasi_oleh' => auth()->id(),
            ]);

            $pesanan->update([
                'status' => StatusPesanan::Pending,
            ]);

            return true;
        });

        if (! $berhasil) {
            return back()->with('error', 'Pembayaran atau pesanan ini sudah diproses.');
        }

        return $this->sinkronKeSheet($writer, 'Pembayaran ditolak. Customer dapat mengunggah bukti baru.');
    }
}