<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusPesanan;
use App\Models\Jas;
use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class EksporTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_ekspor_data_pengguna(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => Role::Customer]);

        $response = $this->actingAs($admin)->get(route('admin.ekspor.pengguna'));

        $response->assertOk();
        $this->assertStringContainsString('data-pengguna', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));

        $baris = $this->bacaXlsx($response);

        $this->assertSame('Nama', $baris[0][0]);
        $this->assertSame('Email', $baris[0][1]);
        $this->assertContains($customer->email, array_column(array_slice($baris, 1), 1));
    }

    public function test_admin_dapat_ekspor_data_pesanan(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => Role::Customer]);
        $kategori = Kategori::create(['nama' => 'Formal', 'slug' => 'formal']);
        $jas = Jas::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Jas Ekspor',
            'deskripsi' => 'Jas untuk pengujian ekspor.',
            'ukuran' => 'S,M,L',
            'harga_sewa' => 50000,
            'stok' => 5,
            'is_aktif' => true,
        ]);
        $pesanan = Pesanan::create([
            'user_id' => $customer->id,
            'jas_id' => $jas->id,
            'tanggal_pesan' => today(),
            'tanggal_mulai' => today()->addDay(),
            'tanggal_selesai' => today()->addDays(2),
            'ukuran' => 'M',
            'jumlah' => 1,
            'total_harga' => 100000,
            'status' => StatusPesanan::Pending,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.ekspor.pesanan'));

        $response->assertOk();
        $this->assertStringContainsString('data-pesanan', $response->headers->get('content-disposition'));

        $baris = $this->bacaXlsx($response);

        $this->assertSame('Kode Pesanan', $baris[0][0]);
        $this->assertContains($pesanan->kode_pesanan, array_column(array_slice($baris, 1), 0));
        $this->assertContains($customer->name, array_column(array_slice($baris, 1), 2));
    }

    public function test_customer_tidak_dapat_mengakses_ekspor(): void
    {
        $customer = User::factory()->create(['role' => Role::Customer]);

        $this->actingAs($customer)->get(route('admin.ekspor.pengguna'))->assertForbidden();
    }

    public function test_admin_dapat_membuka_halaman_ekspor_harian(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.ekspor.index'))->assertOk();
    }

    public function test_command_ekspor_harian_membuat_semua_file_excel(): void
    {
        $folder = storage_path('app/exports/2020-01-02');
        File::deleteDirectory($folder);

        $this->artisan('ekspor:harian', ['--tanggal' => '2020-01-02'])->assertSuccessful();

        $fileWajib = ['pesanan.xlsx', 'pengguna.xlsx', 'pembayaran.xlsx', 'laporan-harian.xlsx'];

        foreach ($fileWajib as $file) {
            $path = $folder.DIRECTORY_SEPARATOR.$file;
            $this->assertFileExists($path);

            $spreadsheet = IOFactory::load($path);
            $this->assertSame('A2', $spreadsheet->getActiveSheet()->getFreezePane());
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }

        File::deleteDirectory($folder);
    }

    public function test_laporan_ekspor_memakai_format_rupiah_dan_tanggal(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => Role::Customer]);
        $kategori = Kategori::create(['nama' => 'Formal', 'slug' => 'formal']);
        $jas = Jas::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Jas Laporan',
            'deskripsi' => 'Jas untuk pengujian laporan.',
            'ukuran' => 'M,L',
            'harga_sewa' => 75000,
            'stok' => 3,
            'is_aktif' => true,
        ]);
        Pesanan::create([
            'user_id' => $customer->id,
            'jas_id' => $jas->id,
            'tanggal_pesan' => '2020-01-15',
            'tanggal_mulai' => '2020-01-16',
            'tanggal_selesai' => '2020-01-18',
            'ukuran' => 'M',
            'jumlah' => 1,
            'total_harga' => 150000,
            'status' => StatusPesanan::Selesai,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.ekspor.laporan', [
            'tanggal_awal' => '2020-01-01',
            'tanggal_akhir' => '2020-01-31',
        ]));

        $response->assertOk();

        $path = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('Laporan Transaksi', $sheet->getTitle());

        $kolomTotal = array_search('Total Harga', $sheet->toArray()[0], true) + 1;
        $hurufTotal = Coordinate::stringFromColumnIndex($kolomTotal);

        $this->assertSame('"Rp" #,##0', $sheet->getStyle($hurufTotal.'2')->getNumberFormat()->getFormatCode());
        $this->assertSame(150000, (int) $sheet->getCell($hurufTotal.'2')->getValue());

        $this->assertSame('DD/MM/YYYY', $sheet->getStyle('A2')->getNumberFormat()->getFormatCode());

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        @unlink($path);
    }

    public function test_admin_dapat_mengunduh_file_ekspor(): void
    {
        $admin = User::factory()->admin()->create();
        $folder = storage_path('app/exports/2020-01-03');
        File::ensureDirectoryExists($folder);
        File::put($folder.DIRECTORY_SEPARATOR.'pesanan.xlsx', 'dummy');

        $this->actingAs($admin)
            ->get(route('admin.ekspor.unduh', ['2020-01-03', 'pesanan.xlsx']))
            ->assertOk();

        File::deleteDirectory($folder);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function bacaXlsx(TestResponse $response): array
    {
        $path = $response->baseResponse->getFile()->getPathname();

        $spreadsheet = IOFactory::load($path);
        $baris = $spreadsheet->getActiveSheet()->toArray();

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        @unlink($path);

        return $baris;
    }
}
