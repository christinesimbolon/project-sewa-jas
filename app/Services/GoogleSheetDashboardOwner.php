<?php

namespace App\Services;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Jas;
use App\Models\Pengeluaran;
use App\Models\Pesanan;
use App\Models\User;
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\AddSheetRequest;
use Google\Service\Sheets\BatchUpdateSpreadsheetRequest;
use Google\Service\Sheets\Request as SheetRequest;
use Google\Service\Sheets\SheetProperties;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Carbon;

/** Mengisi tab spreadsheet yang dipakai dashboard Apps Script owner. */
class GoogleSheetDashboardOwner
{
    public function sinkron(Carbon $awal, Carbon $akhir): void
    {
        $sheetId = (string) config('sewajas.google_sheet_id');
        if ($sheetId === '') {
            throw new \RuntimeException('GOOGLE_SHEET_ID belum diisi di .env.');
        }

        $kredensial = (string) config('sewajas.google_credentials');
        if (! is_file($kredensial)) {
            throw new \RuntimeException('File kredensial Google belum ada: '.$kredensial);
        }

        $client = new Client;
        $client->setApplicationName('Sewa Jas Tanjungpinang - Dashboard Owner');
        $client->setScopes([Sheets::SPREADSHEETS]);
        $client->setAuthConfig($kredensial);
        $client->setAccessType('offline');

        $service = new Sheets($client);
        $spreadsheet = $service->spreadsheets->get($sheetId, ['fields' => 'sheets.properties(sheetId,title)']);

        $sheetIds = [];
        foreach ($spreadsheet->getSheets() as $sheet) {
            $sheetIds[$sheet->getProperties()->getTitle()] = $sheet->getProperties()->getSheetId();
        }

        $tab = [
            'Data_Looker' => [
                ['Tanggal', 'Jenis', 'Customer', 'WhatsApp', 'Produk', 'Pendapatan', 'Pengeluaran', 'Belum Kembali', 'Telat', 'Jatuh Tempo'],
            ],
            'Input_Sewa' => [
                ['Tanggal', 'Customer', 'WhatsApp', 'Produk', 'Harga Sewa', 'Denda', 'Jatuh Tempo', 'Tanggal Kembali', 'Belum Kembali'],
            ],
            'Input_Inventory' => [
                ['Produk', 'Stok'],
            ],
            'Input_Pengeluaran' => [
                ['Tanggal', 'Kategori', 'Keterangan', 'Jumlah'],
            ],
            'Neraca' => [
                ['Kunci', 'Nilai'],
            ],
        ];

        $baris = $this->data($awal, $akhir);

        foreach ($tab as $nama => $header) {
            if (! isset($sheetIds[$nama])) {
                $hasil = $service->spreadsheets->batchUpdate($sheetId, new BatchUpdateSpreadsheetRequest([
                    'requests' => [new SheetRequest([
                        'addSheet' => new AddSheetRequest([
                            'properties' => new SheetProperties(['title' => $nama]),
                        ]),
                    ])],
                ]));
                foreach ($hasil->getReplies() as $reply) {
                    $props = $reply?->getAddSheet()?->getProperties();
                    if ($props) {
                        $sheetIds[$props->getTitle()] = $props->getSheetId();
                    }
                }
            }

            $nilai = array_merge($header, $baris[$nama]);
            $rentang = $nama.'!A1:Z'.max(50, count($nilai) + 5);
            $service->spreadsheets_values->clear($sheetId, $rentang);
            $service->spreadsheets_values->update(
                $sheetId,
                $nama.'!A1',
                new ValueRange(['values' => $nilai]),
                ['valueInputOption' => 'USER_ENTERED'],
            );

            if (isset($sheetIds[$nama])) {
                $service->spreadsheets->batchUpdate($sheetId, new BatchUpdateSpreadsheetRequest([
                    'requests' => [new SheetRequest([
                        'repeatCell' => [
                            'range' => [
                                'sheetId' => $sheetIds[$nama],
                                'startRowIndex' => 0,
                                'endRowIndex' => 1,
                            ],
                            'cell' => ['userEnteredFormat' => [
                                'backgroundColor' => ['red' => 0.498, 'green' => 0.004, 'blue' => 0.122],
                                'textFormat' => ['bold' => true, 'foregroundColor' => ['red' => 1, 'green' => 0.949, 'blue' => 0.914]],
                            ]],
                            'fields' => 'userEnteredFormat(backgroundColor,textFormat)',
                        ],
                    ])],
                ]));
            }
        }
    }

    /** @return array<string, array<int, array<int, string|int|float|null>>> */
    private function data(Carbon $awal, Carbon $akhir): array
    {
        $dataLooker = [];
        $inputSewa = [];

        $pesanan = Pesanan::with(['user', 'jas'])
            ->whereBetween('tanggal_mulai', [$awal->toDateString(), $akhir->toDateString()])
            ->orderBy('tanggal_mulai')
            ->get();

        foreach ($pesanan as $p) {
            $belum = $p->status === StatusPesanan::Dikirim ? 1 : 0;
            $telat = $belum && $p->tanggal_selesai
                ? max(0, (int) now()->startOfDay()->diffInDays($p->tanggal_selesai->copy()->startOfDay(), false))
                : 0;

            $dataLooker[] = [
                $p->tanggal_mulai?->format('Y-m-d') ?? '',
                'Sewa',
                $p->user->name,
                $p->user->nomor_hp ?? '',
                $p->jas->nama,
                (int) $p->total_harga,
                0,
                $belum,
                $telat,
                $p->tanggal_selesai?->format('Y-m-d') ?? '',
            ];

            $inputSewa[] = [
                $p->tanggal_mulai?->format('Y-m-d') ?? '',
                $p->user->name,
                $p->user->nomor_hp ?? '',
                $p->jas->nama,
                (int) $p->total_harga,
                0,
                $p->tanggal_selesai?->format('Y-m-d') ?? '',
                $p->tanggal_dikembalikan?->format('Y-m-d') ?? '',
                $belum,
            ];
        }

        $pengeluaran = Pengeluaran::whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->orderBy('tanggal')
            ->get();

        $inputPengeluaran = [];
        foreach ($pengeluaran as $p) {
            $dataLooker[] = [
                $p->tanggal->format('Y-m-d'),
                'Pengeluaran',
                '',
                '',
                $p->kategori.': '.$p->keterangan,
                0,
                (int) $p->jumlah,
                0,
                0,
                '',
            ];
            $inputPengeluaran[] = [
                $p->tanggal->format('Y-m-d'),
                $p->kategori,
                $p->keterangan ?? '',
                (int) $p->jumlah,
            ];
        }

        $inventory = Jas::aktif()->orderBy('nama')->get()
            ->map(fn (Jas $j) => [$j->nama, (int) $j->stok])
            ->all();

        $pendapatan = (int) Pesanan::whereHas('pembayaran', fn ($q) => $q->where('status', StatusPembayaran::Diverifikasi))->sum('total_harga');
        $pengeluaranSemua = (int) Pengeluaran::sum('jumlah');
        $modal = (int) config('sewajas.modal_awal', 1500000);

        $neraca = [
            ['modal', $modal],
            ['stok', 0],
            ['tetap', 0],
            ['deposito', 0],
            ['arisan', 0],
            ['piutang', 0],
            ['kas', $pendapatan - $pengeluaranSemua],
            ['laba', $pendapatan - $pengeluaranSemua],
        ];

        return [
            'Data_Looker' => $dataLooker,
            'Input_Sewa' => $inputSewa,
            'Input_Inventory' => $inventory,
            'Input_Pengeluaran' => $inputPengeluaran,
            'Neraca' => $neraca,
        ];
    }
}
