<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LaporanRequest;
use App\Services\GoogleSheetDashboardOwner;
use App\Services\GoogleSheetKeuangan;
use App\Support\EksporData;
use App\Support\XlsxExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EksporController extends Controller
{
    public function __construct(
        private readonly EksporData $eksporData,
        private readonly GoogleSheetKeuangan $googleSheet,
        private readonly GoogleSheetDashboardOwner $googleOwner,
    ) {}

    public function index(): View
    {
        $folderEkspor = [];

        foreach (File::directories(storage_path('app/exports')) as $folder) {
            $tanggal = basename($folder);

            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
                continue;
            }

            $folderEkspor[$tanggal] = collect(File::files($folder))
                ->filter(fn ($file) => $file->getExtension() === 'xlsx')
                ->sortBy(fn ($file) => $file->getFilename())
                ->map(fn ($file) => [
                    'nama' => $file->getFilename(),
                    'ukuran' => $this->formatUkuran($file->getSize()),
                    'url' => route('admin.ekspor.unduh', [$tanggal, $file->getFilename()]),
                ])
                ->values()
                ->all();
        }

        krsort($folderEkspor);

        return view('admin.ekspor.index', compact('folderEkspor'));
    }

    public function jalankan(): RedirectResponse
    {
        $exitCode = Artisan::call('ekspor:harian');

        if ($exitCode !== 0) {
            return back()->with('error', 'Sebagian file ekspor gagal dibuat. Tutup file yang sedang terbuka di Excel, lalu coba lagi.');
        }

        return back()->with('sukses', 'Ekspor harian berhasil dibuat. File tersedia di daftar di bawah.');
    }

    public function unduh(string $tanggal, string $file): BinaryFileResponse
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal), 404);
        abort_unless(preg_match('/^[A-Za-z0-9._-]+\.xlsx$/', $file), 404);

        $path = storage_path('app/exports/'.$tanggal.DIRECTORY_SEPARATOR.$file);

        abort_unless(is_file($path), 404);

        return response()->download($path, $file, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function formatUkuran(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 1, ',', '.').' MB';
        }

        return number_format(max(1, $bytes / 1024), 1, ',', '.').' KB';
    }

    public function pesanan(Request $request): BinaryFileResponse
    {
        $data = $this->eksporData->pesanan(
            $request->input('status'),
            $request->filled('q') ? $request->string('q')->trim()->toString() : null,
        );

        return XlsxExporter::unduh(
            'data-pesanan-'.now()->format('Y-m-d-His'),
            $data['kolom'],
            $data['baris'],
            'Data Pesanan',
        );
    }

    public function pengguna(Request $request): BinaryFileResponse
    {
        $data = $this->eksporData->pengguna(
            $request->filled('q') ? $request->string('q')->trim()->toString() : null,
        );

        return XlsxExporter::unduh(
            'data-pengguna-'.now()->format('Y-m-d-His'),
            $data['kolom'],
            $data['baris'],
            'Data Pengguna',
        );
    }

    public function pembayaran(Request $request): BinaryFileResponse
    {
        $data = $this->eksporData->pembayaran(
            $request->input('metode'),
            $request->input('status'),
        );

        return XlsxExporter::unduh(
            'data-pembayaran-'.now()->format('Y-m-d-His'),
            $data['kolom'],
            $data['baris'],
            'Data Pembayaran',
        );
    }

    public function laporan(LaporanRequest $request): BinaryFileResponse
    {
        $awal = $request->filled('tanggal_awal')
            ? Carbon::parse($request->input('tanggal_awal'))->startOfDay()
            : now()->startOfMonth();

        $akhir = $request->filled('tanggal_akhir')
            ? Carbon::parse($request->input('tanggal_akhir'))->endOfDay()
            : now()->endOfMonth();

        $data = $this->eksporData->laporan($awal, $akhir);

        return XlsxExporter::unduh(
            'laporan-transaksi-'.$awal->format('Ymd').'-'.$akhir->format('Ymd'),
            $data['kolom'],
            $data['baris'],
            'Laporan Transaksi',
        );
    }

    public function keuangan(Request $request): BinaryFileResponse
    {
        $awal = $request->filled('dari')
            ? Carbon::parse($request->input('dari'))->startOfDay()
            : now()->startOfMonth();

        $akhir = $request->filled('sampai')
            ? Carbon::parse($request->input('sampai'))->endOfDay()
            : now()->endOfMonth();

        if ($request->filled('bulan') && preg_match('/^\d{4}-\d{2}$/', $request->input('bulan')) === 1) {
            $bulan = Carbon::createFromFormat('Y-m', $request->input('bulan'))->startOfMonth();
            $awal = $bulan->copy()->startOfMonth();
            $akhir = $bulan->copy()->endOfMonth();
        }

        $data = $this->eksporData->keuangan($awal, $akhir);

        return XlsxExporter::unduhKeuangan(
            'laporan-keuangan-'.$awal->format('Ymd').'-'.$akhir->format('Ymd'),
            $data,
            $awal,
            $akhir,
        );
    }

    public function pengeluaran(Request $request): BinaryFileResponse
    {
        $awal = $request->filled('dari')
            ? Carbon::parse($request->input('dari'))->startOfDay()
            : now()->startOfMonth();

        $akhir = $request->filled('sampai')
            ? Carbon::parse($request->input('sampai'))->endOfDay()
            : now()->endOfMonth();

        $data = $this->eksporData->pengeluaran($awal, $akhir);

        return XlsxExporter::unduh(
            'data-pengeluaran-'.$awal->format('Ymd').'-'.$akhir->format('Ymd'),
            $data['kolom'],
            $data['baris'],
            'Data Pengeluaran',
        );
    }

    public function google(Request $request): RedirectResponse
    {
        $awal = $request->filled('dari')
            ? Carbon::parse($request->input('dari'))->startOfDay()
            : now()->subMonth()->startOfMonth();

        $akhir = $request->filled('sampai')
            ? Carbon::parse($request->input('sampai'))->endOfDay()
            : now()->subMonth()->endOfMonth();

        if ($request->filled('bulan') && preg_match('/^\d{4}-\d{2}$/', $request->input('bulan')) === 1) {
            $bulan = Carbon::createFromFormat('Y-m', $request->input('bulan'))->startOfMonth();
            $awal = $bulan->copy()->startOfMonth();
            $akhir = $bulan->copy()->endOfMonth();
        }

        try {
            $data = $this->eksporData->keuangan($awal, $akhir);
            $this->googleSheet->sinkron($awal, $akhir, $data);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal sinkron ke Google Sheets: '.$e->getMessage());
        }

        return back()->with('sukses', 'Laporan berhasil disinkron ke Google Sheets.');
    }

    public function googleOwner(Request $request): RedirectResponse
    {
        $awal = $request->filled('dari')
            ? Carbon::parse($request->input('dari'))->startOfDay()
            : now()->subMonth()->startOfMonth();

        $akhir = $request->filled('sampai')
            ? Carbon::parse($request->input('sampai'))->endOfDay()
            : now()->subMonth()->endOfMonth();

        if ($request->filled('bulan') && preg_match('/^\d{4}-\d{2}$/', $request->input('bulan')) === 1) {
            $bulan = Carbon::createFromFormat('Y-m', $request->input('bulan'))->startOfMonth();
            $awal = $bulan->copy()->startOfMonth();
            $akhir = $bulan->copy()->endOfMonth();
        }

        try {
            $this->googleOwner->sinkron($awal, $akhir);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengisi spreadsheet owner: '.$e->getMessage());
        }

        return back()->with('sukses', 'Spreadsheet dashboard owner berhasil diperbarui.');
    }
}
