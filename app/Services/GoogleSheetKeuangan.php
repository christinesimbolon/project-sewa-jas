<?php

namespace App\Services;

use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\AddSheetRequest;
use Google\Service\Sheets\BatchUpdateSpreadsheetRequest;
use Google\Service\Sheets\Request as SheetRequest;
use Google\Service\Sheets\SheetProperties;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Carbon;

class GoogleSheetKeuangan
{
    /** Sinkronkan laporan keuangan ke Google Sheets yang bisa diakses banyak admin. */
    public function sinkron(Carbon $awal, Carbon $akhir, array $data): void
    {
        $sheetId = (string) config('sewajas.google_sheet_id');
        if ($sheetId === '') {
            throw new \RuntimeException('GOOGLE_SHEET_ID belum diisi di file .env.');
        }

        $kredensial = (string) config('sewajas.google_credentials');
        if (! is_file($kredensial)) {
            throw new \RuntimeException('File kredensial Google belum ada: '.$kredensial);
        }

        $client = new Client;
        $client->setApplicationName('Sewa Jas Tanjungpinang - Laporan Keuangan');
        $client->setScopes([Sheets::SPREADSHEETS]);
        $client->setAuthConfig($kredensial);
        $client->setAccessType('offline');

        $service = new Sheets($client);
        $spreadsheet = $service->spreadsheets->get($sheetId, ['fields' => 'sheets.properties(sheetId,title)']);

        $sheetIds = [];
        foreach ($spreadsheet->getSheets() as $sheet) {
            $sheetIds[$sheet->getProperties()->getTitle()] = $sheet->getProperties()->getSheetId();
        }

        $tambahan = [];
        foreach (['Ringkasan', 'Transaksi', 'Pengeluaran'] as $judul) {
            if (isset($sheetIds[$judul])) {
                continue;
            }
            $tambahan[] = new SheetRequest([
                'addSheet' => new AddSheetRequest([
                    'properties' => new SheetProperties(['title' => $judul]),
                ]),
            ]);
        }

        if ($tambahan !== []) {
            $hasil = $service->spreadsheets->batchUpdate(
                $sheetId,
                new BatchUpdateSpreadsheetRequest(['requests' => $tambahan]),
            );
            foreach ($hasil->getReplies() as $reply) {
                $props = $reply?->getAddSheet()?->getProperties();
                if ($props) {
                    $sheetIds[$props->getTitle()] = $props->getSheetId();
                }
            }
        }

        $formatHeader = [];
        foreach (['Ringkasan', 'Transaksi', 'Pengeluaran'] as $judul) {
            if (! isset($sheetIds[$judul])) {
                continue;
            }
            $formatHeader[] = new SheetRequest([
                'repeatCell' => [
                    'range' => [
                        'sheetId' => $sheetIds[$judul],
                        'startRowIndex' => 0,
                        'endRowIndex' => 1,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 0.55, 'green' => 0.08, 'blue' => 0.22],
                            'textFormat' => [
                                'bold' => true,
                                'foregroundColor' => ['red' => 1, 'green' => 1, 'blue' => 1],
                            ],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,textFormat)',
                ],
            ]);
        }

        if ($formatHeader !== []) {
            $service->spreadsheets->batchUpdate(
                $sheetId,
                new BatchUpdateSpreadsheetRequest(['requests' => $formatHeader]),
            );
        }

        $nilaiTransaksi = array_merge([$data['kolom']], collect($data['baris'])->values()->all());
        $nilaiPengeluaran = array_merge([$data['kolom_pengeluaran']], collect($data['baris_pengeluaran'])->values()->all());
        $barisTransaksi = max(2, count($nilaiTransaksi));
        $barisPengeluaran = max(2, count($nilaiPengeluaran));

        $nilaiRingkasan = [
            ['Laporan Keuangan Sewa Jas Tanjungpinang'],
            ['Periode', $awal->format('d/m/Y').' s/d '.$akhir->format('d/m/Y')],
            ['Pendapatan', '=SUM(Transaksi!H2:H'.$barisTransaksi.')+SUM(Transaksi!I2:I'.$barisTransaksi.')'],
            ['Pengeluaran', '=SUM(Pengeluaran!D2:D'.$barisPengeluaran.')'],
            ['Laba', '=B3-B4'],
        ];

        $rentang = [
            'Ringkasan!A1:Z50',
            'Transaksi!A1:Z'.max(50, $barisTransaksi + 5),
            'Pengeluaran!A1:Z'.max(50, $barisPengeluaran + 5),
        ];

        foreach ($rentang as $range) {
            $service->spreadsheets_values->clear($sheetId, $range);
        }

        $service->spreadsheets_values->update(
            $sheetId,
            'Ringkasan!A1',
            new ValueRange(['values' => $nilaiRingkasan]),
            ['valueInputOption' => 'USER_ENTERED'],
        );
        $service->spreadsheets_values->update(
            $sheetId,
            'Transaksi!A1',
            new ValueRange(['values' => $nilaiTransaksi]),
            ['valueInputOption' => 'USER_ENTERED'],
        );
        $service->spreadsheets_values->update(
            $sheetId,
            'Pengeluaran!A1',
            new ValueRange(['values' => $nilaiPengeluaran]),
            ['valueInputOption' => 'USER_ENTERED'],
        );
    }
}
