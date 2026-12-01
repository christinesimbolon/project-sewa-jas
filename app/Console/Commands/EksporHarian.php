<?php

namespace App\Console\Commands;

use App\Support\EksporData;
use App\Support\XlsxExporter;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class EksporHarian extends Command
{
    protected $signature = 'ekspor:harian {--tanggal= : Tanggal ekspor dalam format Y-m-d (default hari ini)}';

    protected $description = 'Membuat file Excel harian untuk pesanan, pengguna, pembayaran, dan laporan.';

    public function handle(EksporData $eksporData): int
    {
        $tanggal = $this->option('tanggal')
            ? Carbon::parse($this->option('tanggal'), 'Asia/Jakarta')
            : now('Asia/Jakarta');

        $folder = storage_path('app/exports/'.$tanggal->format('Y-m-d'));

        File::ensureDirectoryExists($folder);

        $daftarEkspor = [
            'pesanan' => ['judul' => 'Data Pesanan', 'data' => $eksporData->pesanan()],
            'pengguna' => ['judul' => 'Data Pengguna', 'data' => $eksporData->pengguna()],
            'pembayaran' => ['judul' => 'Data Pembayaran', 'data' => $eksporData->pembayaran()],
            'laporan-harian' => [
                'judul' => 'Laporan Harian',
                'data' => $eksporData->laporan(
                    $tanggal->copy()->startOfDay(),
                    $tanggal->copy()->endOfDay(),
                ),
            ],
        ];

        $gagal = 0;

        foreach ($daftarEkspor as $nama => $ekspor) {
            $path = $folder.DIRECTORY_SEPARATOR.$nama.'.xlsx';

            try {
                XlsxExporter::simpan($path, $ekspor['data']['kolom'], $ekspor['data']['baris'], $ekspor['judul']);
                $this->line('  ✓ '.$nama.'.xlsx');
            } catch (\RuntimeException $e) {
                $gagal++;
                $this->error('  ✗ '.$nama.'.xlsx: '.$e->getMessage());
            }
        }

        if ($gagal > 0) {
            $this->warn('Sebagian file gagal dibuat. Tutup file ekspor yang sedang terbuka, lalu jalankan ulang perintah ini.');

            return self::FAILURE;
        }

        $this->info('Ekspor harian disimpan di: '.$folder);

        return self::SUCCESS;
    }
}
