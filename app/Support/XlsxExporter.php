<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class XlsxExporter
{
    private const WARNA_HEADER = '1F2937';

    private const WARNA_ZEBRA = 'F3F4F6';

    private const WARNA_BORDER = 'D1D5DB';

    /**
     * Unduh data sebagai file Excel (.xlsx) yang sudah diformat rapi.
     *
     * @param  array<int, string>  $kolom
     * @param  iterable<int, array<int, string|int|float|null>>  $baris
     */
    public static function unduh(string $namaFile, array $kolom, iterable $baris, string $judul = 'Ekspor'): BinaryFileResponse
    {
        $path = self::pathSementara($namaFile);

        self::tulis($path, $kolom, $baris, $judul);

        return response()
            ->download($path, $namaFile.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Simpan data sebagai file Excel (.xlsx), dipakai oleh ekspor terjadwal.
     *
     * @param  array<int, string>  $kolom
     * @param  iterable<int, array<int, string|int|float|null>>  $baris
     */
    public static function simpan(string $path, array $kolom, iterable $baris, string $judul = 'Ekspor'): void
    {
        $tmp = self::pathSementara(basename($path, '.xlsx'));

        self::tulis($tmp, $kolom, $baris, $judul);

        // Di Windows file tujuan bisa terkunci sementara oleh Excel, antivirus, atau proses lain.
        for ($percobaan = 1; $percobaan <= 5; $percobaan++) {
            error_clear_last();

            if (@rename($tmp, $path)) {
                return;
            }

            usleep(300_000);
        }

        @unlink($tmp);

        throw new \RuntimeException(
            'File "'.basename($path).'" sedang dipakai aplikasi lain (mungkin terbuka di Excel). '
            .'Tutup file tersebut lalu jalankan ekspor lagi.'
        );
    }

    /**
     * @param  array<int, string>  $kolom
     * @param  iterable<int, array<int, string|int|float|null>>  $baris
     */
    private static function tulis(string $path, array $kolom, iterable $baris, string $judul): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($judul, 0, 31));

        $jumlahKolom = count($kolom);
        $kolomTerakhir = Coordinate::stringFromColumnIndex($jumlahKolom);

        $lebar = [];
        $formatKolom = [];

        foreach ($kolom as $index => $judulKolom) {
            $sheet->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($index + 1).'1',
                $judulKolom,
                DataType::TYPE_STRING,
            );

            $lebar[$index] = mb_strlen($judulKolom) + 2;
        }

        $nomorBaris = 2;

        foreach ($baris as $row) {
            $index = 0;

            foreach ($row as $nilai) {
                $kolomHuruf = Coordinate::stringFromColumnIndex($index + 1);

                [$nilai, $format] = self::normalisasi($kolom[$index], $nilai);

                if ($format !== null) {
                    $formatKolom[$index] = $format;
                }

                $sel = $kolomHuruf.$nomorBaris;

                if (is_int($nilai) || is_float($nilai)) {
                    $sheet->setCellValue($sel, $nilai);
                } else {
                    $teks = (string) ($nilai ?? '');
                    $sheet->setCellValueExplicit($sel, $teks, DataType::TYPE_STRING);
                }

                $lebar[$index] = max($lebar[$index], mb_strlen((string) ($nilai ?? '')) + 2);

                $index++;
            }

            $nomorBaris++;
        }

        $barisTerakhir = max(1, $nomorBaris - 1);
        $rentang = 'A1:'.$kolomTerakhir.$barisTerakhir;

        // Header
        $sheet->getStyle('A1:'.$kolomTerakhir.'1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::WARNA_HEADER],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => self::WARNA_BORDER],
                ],
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(30);

        // Isi tabel
        if ($barisTerakhir >= 2) {
            $sheet->getStyle('A2:'.$kolomTerakhir.$barisTerakhir)->applyFromArray([
                'font' => ['size' => 10],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => self::WARNA_BORDER],
                    ],
                ],
            ]);

            for ($r = 2; $r <= $barisTerakhir; $r++) {
                if ($r % 2 === 0) {
                    $sheet->getStyle('A'.$r.':'.$kolomTerakhir.$r)
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setRGB(self::WARNA_ZEBRA);
                }
            }

            foreach ($formatKolom as $index => $format) {
                $kolomHuruf = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->getStyle($kolomHuruf.'2:'.$kolomHuruf.$barisTerakhir)
                    ->getNumberFormat()
                    ->setFormatCode($format);

                if ($format === self::FORMAT_UANG) {
                    $sheet->getStyle($kolomHuruf.'2:'.$kolomHuruf.$barisTerakhir)
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                } elseif (str_starts_with($format, 'DD')) {
                    $sheet->getStyle($kolomHuruf.'2:'.$kolomHuruf.$barisTerakhir)
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            }
        }

        // Lebar kolom otomatis, dibatasi agar tidak terlalu lebar.
        foreach ($lebar as $index => $panjang) {
            $kolomHuruf = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->getColumnDimension($kolomHuruf)
                ->setWidth(min(45, max(10, $panjang)));
        }

        // Header tetap terlihat saat digulir dan bisa difilter.
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($rentang);

        // Siap dicetak mendatar dalam satu halaman lebar.
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.5)->setBottom(0.5)->setLeft(0.4)->setRight(0.4);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 1);

        $spreadsheet->getProperties()
            ->setCreator('Sewajas.tanjungpinang')
            ->setTitle($judul)
            ->setDescription('Ekspor data '.$judul.' dari Sewajas.tanjungpinang.');

        (new Xlsx($spreadsheet))->save($path);

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
    }

    /**
     * Unduh laporan keuangan dengan sheet Ringkasan, Transaksi, dan Pengeluaran.
     * Pendapatan, pengeluaran, dan laba memakai rumus Excel otomatis.
     *
     * @param  array{kolom: array<int, string>, baris: iterable<int, array<int, string|int|null>>, kolom_pengeluaran: array<int, string>, baris_pengeluaran: iterable<int, array<int, string|int|null>>}  $data
     */
    public static function unduhKeuangan(string $namaFile, array $data, Carbon $awal, Carbon $akhir): BinaryFileResponse
    {
        $path = self::pathSementara($namaFile);
        $spreadsheet = new Spreadsheet;

        $ringkasan = $spreadsheet->getActiveSheet();
        $ringkasan->setTitle('Ringkasan');
        $transaksi = $spreadsheet->createSheet();
        $transaksi->setTitle('Transaksi');
        $pengeluaran = $spreadsheet->createSheet();
        $pengeluaran->setTitle('Pengeluaran');

        self::tulisSheet($transaksi, $data['kolom'], $data['baris'], [7, 8], 8);
        self::tulisSheet($pengeluaran, $data['kolom_pengeluaran'], $data['baris_pengeluaran'], [3], 8);

        $barisTransaksi = max(2, count($data['baris']) + 1);
        $barisPengeluaran = max(2, count($data['baris_pengeluaran']) + 1);

        $ringkasan->setCellValue('A1', 'Laporan Keuangan Sewa Jas Tanjungpinang');
        $ringkasan->mergeCells('A1:B1');
        $ringkasan->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $ringkasan->setCellValue('A2', 'Periode');
        $ringkasan->setCellValue('B2', $awal->format('d/m/Y').' s/d '.$akhir->format('d/m/Y'));
        $ringkasan->setCellValue('A4', 'Pendapatan');
        $ringkasan->setCellValue('B4', '=SUM(Transaksi!H2:H'.$barisTransaksi.')+SUM(Transaksi!I2:I'.$barisTransaksi.')');
        $ringkasan->setCellValue('A5', 'Pengeluaran');
        $ringkasan->setCellValue('B5', '=SUM(Pengeluaran!D2:D'.$barisPengeluaran.')');
        $ringkasan->setCellValue('A6', 'Laba');
        $ringkasan->setCellValue('B6', '=B4-B5');

        $ringkasan->getStyle('A4:A6')->getFont()->setBold(true);
        $ringkasan->getStyle('B4:B6')->getNumberFormat()->setFormatCode(self::FORMAT_UANG);
        $ringkasan->getStyle('A6:B6')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('8B1538');
        $ringkasan->getStyle('A6:B6')->getFont()->getColor()->setRGB('FFFFFF');
        $ringkasan->getColumnDimension('A')->setWidth(24);
        $ringkasan->getColumnDimension('B')->setWidth(28);

        $spreadsheet->setActiveSheetIndex(0);
        $spreadsheet->getProperties()
            ->setCreator('Sewajas.tanjungpinang')
            ->setTitle('Laporan Keuangan')
            ->setDescription('Laporan keuangan otomatis Sewa Jas Tanjungpinang.');

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return response()
            ->download($path, $namaFile.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Tulis satu worksheet dengan header merah, filter, dan format uang.
     *
     * @param  array<int, string>  $kolom
     * @param  iterable<int, array<int, string|int|null>>  $baris
     * @param  array<int, int>  $kolomUang
     */
    private static function tulisSheet($sheet, array $kolom, iterable $baris, array $kolomUang, int $lebarMaks): void
    {
        $jumlahKolom = count($kolom);
        $terakhir = Coordinate::stringFromColumnIndex($jumlahKolom);
        $nomor = 1;

        foreach ($kolom as $index => $judul) {
            $sheet->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($index + 1).'1',
                $judul,
                DataType::TYPE_STRING,
            );
        }

        foreach ($baris as $row) {
            $nomor++;
            $index = 0;
            foreach ($row as $nilai) {
                $sel = Coordinate::stringFromColumnIndex($index + 1).$nomor;
                if (is_int($nilai) || is_float($nilai)) {
                    $sheet->setCellValue($sel, $nilai);
                } else {
                    $sheet->setCellValueExplicit($sel, (string) ($nilai ?? ''), DataType::TYPE_STRING);
                }
                $index++;
            }
        }

        $sheet->getStyle('A1:'.$terakhir.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '8B1538']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_BORDER]]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        if ($nomor >= 2) {
            $sheet->getStyle('A2:'.$terakhir.$nomor)->applyFromArray([
                'font' => ['size' => 10],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::WARNA_BORDER]]],
            ]);
            foreach ($kolomUang as $index) {
                $huruf = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->getStyle($huruf.'2:'.$huruf.$nomor)->getNumberFormat()->setFormatCode(self::FORMAT_UANG);
            }
        }

        foreach ($kolom as $index => $judul) {
            $huruf = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->getColumnDimension($huruf)->setWidth(min($lebarMaks, max(12, mb_strlen($judul) + 4)));
        }

        $sheet->setAutoFilter('A1:'.$terakhir.max(1, $nomor));
        $sheet->freezePane('A2');
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
    }

    private const FORMAT_UANG = '"Rp" #,##0';

    /**
     * Ubah nilai menjadi tipe sel Excel yang sesuai.
     *
     * @return array{0: mixed, 1: string|null}
     */
    private static function normalisasi(string $judulKolom, mixed $nilai): array
    {
        $header = mb_strtolower($judulKolom);

        if (is_int($nilai) || is_float($nilai)) {
            if (str_contains($header, 'harga') || str_contains($header, 'belanja')) {
                return [$nilai, self::FORMAT_UANG];
            }

            return [$nilai, '0'];
        }

        if (is_string($nilai) && preg_match('/^\d{2}\/\d{2}\/\d{4}( \d{2}:\d{2})?$/', $nilai) === 1) {
            $denganJam = strlen($nilai) > 10;
            $format = $denganJam ? 'd/m/Y H:i' : 'd/m/Y';

            $tanggal = \DateTime::createFromFormat('!'.$format, $nilai);

            if ($tanggal !== false) {
                return [
                    ExcelDate::PHPToExcel($tanggal),
                    $denganJam ? 'DD/MM/YYYY HH:MM' : 'DD/MM/YYYY',
                ];
            }
        }

        return [$nilai, null];
    }

    private static function pathSementara(string $nama): string
    {
        $folder = storage_path('app/exports/.tmp');

        if (! is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        return $folder.DIRECTORY_SEPARATOR.$nama.'-'.bin2hex(random_bytes(6)).'.xlsx';
    }
}
