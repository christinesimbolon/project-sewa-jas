<?php

namespace App\Services;

use App\Enums\StatusPesanan;
use App\Models\Jas;
use App\Models\Pengeluaran;
use App\Models\Pesanan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class EformSheetWriter
{
    /** Kirim data database website ke spreadsheet yang sama dengan e-form. */
    public function sinkron(): int
    {
        if (app()->runningUnitTests()) {
            return 0;
        }

        $json = $this->kirim([
            'action' => 'import',
            'rows' => $this->barisPesanan(),
            'pengeluaran' => Pengeluaran::orderBy('tanggal')->orderBy('id')->get()
                ->map(fn (Pengeluaran $p) => [
                    $p->tanggal->format('d/m/Y'),
                    $p->kategori,
                    $p->keterangan ?? '-',
                    (int) $p->jumlah,
                ])
                ->values()
                ->all(),
            'cfg' => [
                'items' => Jas::aktif()->orderBy('nama')->get()
                    ->map(fn (Jas $j) => ['n' => $j->nama, 'h' => (int) $j->harga_sewa])
                    ->values()
                    ->all(),
                'jam' => '20:00',
                'dendaPct' => 50,
            ],
            'bukti' => $this->buktiPembayaran(),
        ]);

        return (int) ($json['imported'] ?? 0);
    }

    /** Catat pengembalian dari website ke tab Pengembalian spreadsheet. */
    public function kembali(Pesanan $pesanan): int
    {
        if (app()->runningUnitTests()) {
            return 0;
        }

        $json = $this->kirim([
            'action' => 'kembali',
            'id' => $this->idPesanan($pesanan),
            'telat' => (int) $pesanan->hari_terlambat,
            'denda' => (int) $pesanan->total_denda,
            'bayarKembali' => 0,
            'metodeKembali' => $pesanan->pembayaran?->metode?->label() ?? 'Cash',
        ]);

        return (int) ($json['updated'] ?? 0);
    }

    /** @return array<string, mixed> */
    private function kirim(array $payload): array
    {
        $url = (string) config('sewajas.eform_api_url');
        if ($url === '') {
            throw new \RuntimeException('SEWAJAS_EFORM_API belum diisi di .env.');
        }

        $response = Http::timeout(60)
            ->withoutVerifying()
            ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
            ->acceptJson()
            ->asJson()
            ->post($url, array_merge([
                'pin' => (string) config('sewajas.eform_pin', '1234'),
            ], $payload));

        if (! $response->successful()) {
            throw new \RuntimeException('Web App e-form merespons HTTP '.$response->status());
        }

        $json = $response->json();
        if (! is_array($json) || empty($json['ok'])) {
            throw new \RuntimeException('Gagal '.($payload['action'] ?? 'mengirim').': '.($json['error'] ?? 'respons tidak dikenal'));
        }

        return $json;
    }

    private function idPesanan(Pesanan $p): string
    {
        return 'SJ-'.($p->created_at ?? today())->format('ymd').'-'.str_pad((string) $p->id, 3, '0', STR_PAD_LEFT);
    }

    /** Kirim bukti pembayaran ke Drive melalui Apps Script. */
    private function buktiPembayaran(): array
    {
        return \App\Models\Pembayaran::whereNotNull('bukti_pembayaran')
            ->get()
            ->filter(fn ($p) => Storage::disk('public')->exists($p->bukti_pembayaran))
            ->map(function ($p) {
                $path = Storage::disk('public')->path($p->bukti_pembayaran);
                $jenis = mime_content_type($path) ?: 'image/jpeg';
                $isi = base64_encode((string) file_get_contents($path));

                return [
                    'id' => $this->idPesanan($p->pesanan),
                    'dataUrl' => 'data:'.$jenis.';base64,'.$isi,
                ];
            })
            ->values()
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function barisPesanan(): array
    {
        return Pesanan::with(['user', 'jas'])
            ->orderBy('id')
            ->get()
            ->map(function (Pesanan $p) {
                $dibayar = (int) ($p->pembayaran?->status?->value === 'diverifikasi' ? $p->total_harga : 0);

                return [
                    'id' => $this->idPesanan($p),
                    'dibuat' => $p->created_at?->format('Y-m-d H:i') ?? '',
                    'status' => $p->status === StatusPesanan::Dikirim ? 'disewa' : ($p->status === StatusPesanan::Selesai ? 'kembali' : 'disewa'),
                    'nama' => $p->user->name,
                    'hp' => $p->user->nomor_hp ?? '',
                    'itemsTxt' => $p->jas->nama,
                    'ukuran' => $p->ukuran,
                    'ambil' => $p->tanggal_mulai?->format('Y-m-d') ?? '',
                    'kembali' => $p->tanggal_selesai?->format('Y-m-d') ?? '',
                    'jam' => '20:00',
                    'hari' => $p->lama_sewa,
                    'hargaHari' => (int) $p->jas->harga_sewa,
                    'total' => (int) $p->total_harga,
                    'bayar' => $dibayar > 0 ? 'Lunas' : 'DP 50%',
                    'dibayar' => $dibayar,
                    'metode' => $p->pembayaran?->metode?->label() ?? 'Cash',
                    'denda' => (int) $p->total_denda,
                    'bayarKembali' => 0,
                    'metodeKembali' => '',
                    'fotoKtp' => '',
                    'fotoAmbil' => '',
                ];
            })
            ->all();
    }
}
