<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\StoreKeranjangRequest;
use App\Http\Requests\UpdateKeranjangRequest;
use App\Models\Jas;
use App\Models\Keranjang;
use App\Models\Pesanan;
use App\Enums\StatusPesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    public function index(): View
    {
        $items = Keranjang::with(['jas.kategori'])
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        $total = $items->sum(fn (Keranjang $item) => $item->subtotal);

        return view('keranjang', compact('items', 'total'));
    }

    public function store(StoreKeranjangRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $item = Keranjang::firstOrNew([
            'user_id' => $request->user()->id,
            'jas_id' => $data['jas_id'],
            'ukuran' => strtoupper(trim($data['ukuran'])),
        ]);

        $item->jumlah = ($item->exists ? $item->jumlah : 0) + (int) $data['jumlah'];
        $item->tanggal_mulai = $data['tanggal_mulai'];
        $item->tanggal_selesai = $data['tanggal_selesai'];
        $item->save();

        return redirect()->route('keranjang.index')
            ->with('sukses', 'Jas berhasil ditambahkan ke keranjang.');
    }

    public function update(UpdateKeranjangRequest $request, Keranjang $keranjang): RedirectResponse
    {
        $keranjang->update(['jumlah' => $request->integer('jumlah')]);

        return back()->with('sukses', 'Jumlah item diperbarui.');
    }

    public function destroy(Keranjang $keranjang): RedirectResponse
    {
        abort_if($keranjang->user_id !== auth()->id(), 403);

        $keranjang->delete();

        return back()->with('sukses', 'Item dihapus dari keranjang.');
    }

    public function kosongkan(): RedirectResponse
    {
        Keranjang::where('user_id', auth()->id())->delete();

        return back()->with('sukses', 'Keranjang dikosongkan.');
    }

    public function checkout(CheckoutRequest $request): RedirectResponse
    {
        $items = Keranjang::with('jas')
            ->where('user_id', $request->user()->id)
            ->get();

        if ($items->isEmpty()) {
            return redirect()->route('keranjang.index')->with('error', 'Keranjang masih kosong.');
        }

        try {
            $pesananBaru = DB::transaction(function () use ($items, $request) {
                $daftarPesanan = [];

                foreach ($items as $item) {
                    /** @var Jas $jas */
                    $jas = Jas::lockForUpdate()->find($item->jas_id);

                    if (! $jas || ! $jas->is_aktif) {
                        throw new \RuntimeException('Jas "'.($jas->nama ?? 'tidak diketahui').'" sudah tidak tersedia.');
                    }

                    if (! $jas->tanpaStok() && $jas->stok < $item->jumlah) {
                        throw new \RuntimeException("Stok {$jas->nama} tidak mencukupi. Sisa {$jas->stok}.");
                    }

                    $daftarPesanan[] = Pesanan::create([
                        'user_id' => $request->user()->id,
                        'jas_id' => $jas->id,
                        'tanggal_pesan' => today(),
                        'tanggal_mulai' => $item->tanggal_mulai,
                        'tanggal_selesai' => $item->tanggal_selesai,
                        'ukuran' => $item->ukuran,
                        'jumlah' => $item->jumlah,
                        'total_harga' => $jas->hargaUntukUkuran($item->ukuran) * $item->jumlah * $item->lama_sewa,
                        'status' => StatusPesanan::Pending,
                        'catatan' => $request->input('catatan'),
                    ]);

                    if (! $jas->tanpaStok()) {
                        $jas->decrement('stok', $item->jumlah);
                    }
                }

                Keranjang::where('user_id', $request->user()->id)->delete();

                return $daftarPesanan;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->away($this->tautanWhatsAppCheckout($pesananBaru, $request->input('catatan')));
    }

    /**
     * Bangun pesan WhatsApp berisi detail pesanan yang baru dibuat.
     *
     * @param  array<int, Pesanan>  $daftarPesanan
     */
    private function tautanWhatsAppCheckout(array $daftarPesanan, ?string $catatan): string
    {
        $pesan = "Halo Admin Sewa Jas Tanjungpinang, saya baru melakukan checkout dan ingin menanyakan ketersediaan pesanan berikut:\n\n";

        foreach ($daftarPesanan as $index => $pesanan) {
            $pesanan->loadMissing('jas');

            $pesan .= ($index + 1).". Kode: {$pesanan->kode_pesanan}\n";
            $pesan .= "   Jas: {$pesanan->jas->nama}\n";
            $pesan .= "   Ukuran: {$pesanan->ukuran}\n";
            $pesan .= "   Jumlah: {$pesanan->jumlah} unit\n";
            $pesan .= '   Tanggal sewa: '.$pesanan->tanggal_mulai->format('d/m/Y').' - '.$pesanan->tanggal_selesai->format('d/m/Y')."\n";
            $pesan .= '   Total: Rp '.number_format($pesanan->total_harga, 0, ',', '.')."\n\n";
        }

        if (filled($catatan)) {
            $pesan .= "Catatan: {$catatan}\n\n";
        }

        $pesan .= 'Apakah pesanan di atas masih tersedia? Mohon konfirmasinya. Terima kasih.';

        return 'https://wa.me/'.config('sewajas.whatsapp').'?text='.rawurlencode($pesan);
    }
}
