<?php

namespace App\Http\Controllers;

use App\Enums\StatusPesanan;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\StoreKeranjangRequest;
use App\Http\Requests\UpdateKeranjangRequest;
use App\Models\Jas;
use App\Models\Keranjang;
use App\Models\Pesanan;
use App\Support\PesanWhatsApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    /** Kunci session untuk menyimpan barang keranjang yang dicentang. */
    private const SESSION_PILIHAN = 'keranjang_terpilih';

    public function index(): View
    {
        $items = Keranjang::with(['jas.kategori'])
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        $idKeranjang = $items->pluck('id')->map(fn ($id) => (int) $id)->all();
        $terpilih = $this->pilihanTersimpan($idKeranjang);
        session([self::SESSION_PILIHAN => $terpilih]);

        $itemTerpilih = $items->whereIn('id', $terpilih);
        $totalTerpilih = (int) $itemTerpilih->sum(fn (Keranjang $item) => $item->subtotal);
        $jumlahTerpilih = $itemTerpilih->count();
        $durasi = $itemTerpilih->map(fn (Keranjang $item) => $item->lama_sewa);

        $durasiTeks = '—';
        if ($durasi->isNotEmpty()) {
            $min = $durasi->min();
            $max = $durasi->max();
            $durasiTeks = $min === $max ? $min.' hari' : $min.'–'.$max.' hari';
        }

        return view('keranjang', compact(
            'items',
            'terpilih',
            'totalTerpilih',
            'jumlahTerpilih',
            'durasiTeks',
        ));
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

    /**
     * Simpan pilihan checkbox ke session agar tetap konsisten setelah
     * halaman di-refresh atau jumlah barang diubah.
     */
    public function pilih(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['integer', 'distinct'],
        ]);

        $diminta = collect($data['item_ids'] ?? [])->map(fn ($id) => (int) $id);

        $valid = Keranjang::where('user_id', $request->user()->id)
            ->whereIn('id', $diminta)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $request->session()->put(self::SESSION_PILIHAN, $valid);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'item_ids' => $valid]);
        }

        return back();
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
        $this->hapusPilihan([$keranjang->id]);

        return back()->with('sukses', 'Item dihapus dari keranjang.');
    }

    public function kosongkan(): RedirectResponse
    {
        Keranjang::where('user_id', auth()->id())->delete();
        session()->forget(self::SESSION_PILIHAN);

        return back()->with('sukses', 'Keranjang dikosongkan.');
    }

    public function checkout(CheckoutRequest $request): RedirectResponse
    {
        $diminta = collect($request->validated()['item_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        try {
            $pesananBaru = DB::transaction(function () use ($diminta, $request) {
                $items = Keranjang::where('user_id', $request->user()->id)
                    ->whereIn('id', $diminta)
                    ->lockForUpdate()
                    ->get();

                // Jangan pernah memproses ID yang bukan milik customer ini.
                if ($items->count() !== $diminta->count()) {
                    throw new \RuntimeException('Sebagian barang yang dipilih tidak ditemukan di keranjang. Muat ulang halaman lalu coba lagi.');
                }

                // Kunci baris jas agar dua checkout bersamaan tidak memakai stok yang sama.
                $daftarJas = Jas::with('kategori')
                    ->whereIn('id', $items->pluck('jas_id')->unique())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                // Satu jas bisa muncul di beberapa baris (ukuran berbeda),
                // jadi cek stok memakai total kebutuhan seluruh baris terpilih.
                $kebutuhanStok = $items
                    ->groupBy('jas_id')
                    ->map(fn ($baris) => (int) $baris->sum('jumlah'));

                $daftarPesanan = [];

                foreach ($items as $item) {
                    /** @var Jas|null $jas */
                    $jas = $daftarJas->get($item->jas_id);

                    if (! $jas || ! $jas->is_aktif) {
                        throw new \RuntimeException('Jas "'.($jas->nama ?? 'tidak diketahui').'" sudah tidak tersedia.');
                    }

                    if ($item->tanggal_mulai->lt(today()) || $item->tanggal_selesai->lt($item->tanggal_mulai)) {
                        throw new \RuntimeException('Tanggal sewa '.$jas->nama.' sudah tidak valid. Perbarui tanggal sewa terlebih dahulu.');
                    }

                    $butuhStok = (int) ($kebutuhanStok[$jas->id] ?? $item->jumlah);

                    if (! $jas->tanpaStok() && $jas->stok < $butuhStok) {
                        throw new \RuntimeException("Stok {$jas->nama} tidak mencukupi. Sisa {$jas->stok}.");
                    }

                    // Harga selalu dihitung ulang dari database, bukan dari browser.
                    $hargaSatuan = $jas->hargaUntukUkuran($item->ukuran);
                    $subtotal = $hargaSatuan * $item->jumlah * $item->lama_sewa;

                    $daftarPesanan[] = Pesanan::create([
                        'user_id' => $request->user()->id,
                        'jas_id' => $jas->id,
                        'tanggal_pesan' => today(),
                        'tanggal_mulai' => $item->tanggal_mulai,
                        'tanggal_selesai' => $item->tanggal_selesai,
                        'ukuran' => $item->ukuran,
                        'jumlah' => $item->jumlah,
                        'total_harga' => $subtotal,
                        'status' => StatusPesanan::Pending,
                        'catatan' => $request->input('catatan'),
                    ]);

                    if (! $jas->tanpaStok()) {
                        $jas->decrement('stok', $item->jumlah);
                    }
                }

                // Hanya barang yang dipilih yang dihapus dari keranjang.
                Keranjang::whereIn('id', $items->pluck('id'))->delete();

                return $daftarPesanan;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Barang yang tidak dipilih tetap tersimpan di session dan keranjang.
        $this->hapusPilihan($diminta->all());

        return redirect()->away($this->tautanWhatsAppCheckout($pesananBaru));
    }

    /**
     * Ambil pilihan dari session, lalu buang ID yang sudah tidak ada di keranjang.
     *
     * @param  array<int, int>  $idKeranjang
     * @return array<int, int>
     */
    private function pilihanTersimpan(array $idKeranjang): array
    {
        return collect(session(self::SESSION_PILIHAN, []))
            ->map(fn ($id) => (int) $id)
            ->intersect($idKeranjang)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $ids
     */
    private function hapusPilihan(array $ids): void
    {
        $ids = array_map('intval', $ids);

        $sisa = collect(session(self::SESSION_PILIHAN, []))
            ->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => in_array($id, $ids, true))
            ->unique()
            ->values()
            ->all();

        session([self::SESSION_PILIHAN => $sisa]);
    }

    /**
     * Bangun tautan WhatsApp memakai template lama dengan daftar barang terpilih.
     *
     * @param  array<int, Pesanan>  $daftarPesanan
     */
    private function tautanWhatsAppCheckout(array $daftarPesanan): string
    {
        $pesan = PesanWhatsApp::checkout($daftarPesanan);

        return 'https://wa.me/'.config('sewajas.whatsapp').'?text='.rawurlencode($pesan);
    }
}
