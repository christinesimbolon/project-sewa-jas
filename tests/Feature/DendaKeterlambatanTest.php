<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusPesanan;
use App\Models\Jas;
use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DendaKeterlambatanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatJas(int $harga = 50000): Jas
    {
        $kategori = Kategori::create(['nama' => 'Formal '.uniqid(), 'slug' => 'formal-'.uniqid()]);

        return Jas::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Jas Uji '.uniqid(),
            'deskripsi' => 'Jas untuk pengujian denda.',
            'ukuran' => 'S,M,L',
            'harga_sewa' => $harga,
            'stok' => 5,
            'is_aktif' => true,
        ]);
    }

    private function buatPesanan(int $totalHarga, string $jatuhTempo = '2026-12-10'): Pesanan
    {
        return Pesanan::create([
            'user_id' => User::factory()->create(['role' => Role::Customer])->id,
            'jas_id' => $this->buatJas()->id,
            'tanggal_pesan' => '2026-12-01',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => $jatuhTempo,
            'ukuran' => 'M',
            'jumlah' => 1,
            'total_harga' => $totalHarga,
            'status' => StatusPesanan::Dikirim,
        ]);
    }

    private function kembalikan(Pesanan $pesanan, string $tanggal): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.pesanan.selesai', $pesanan), [
                'tanggal_dikembalikan' => $tanggal,
            ])
            ->assertRedirect();
    }

    public function test_tepat_waktu_denda_nol(): void
    {
        $pesanan = $this->buatPesanan(100000);

        $this->kembalikan($pesanan, '2026-12-10');

        $pesanan->refresh();
        $this->assertSame(0, $pesanan->hari_terlambat);
        $this->assertSame(0, $pesanan->total_denda);
        $this->assertSame(StatusPesanan::Selesai, $pesanan->status);
        $this->assertSame('Sudah Dikembalikan Tepat Waktu', $pesanan->status_pengembalian);
        $this->assertNotNull($pesanan->denda_dihitung_pada);
    }

    public function test_terlambat_satu_hari_denda_lima_puluh_persen(): void
    {
        $pesanan = $this->buatPesanan(100000);

        $this->kembalikan($pesanan, '2026-12-11');

        $pesanan->refresh();
        $this->assertSame(1, $pesanan->hari_terlambat);
        $this->assertSame(50000, $pesanan->denda_per_hari);
        $this->assertSame(50000, $pesanan->total_denda);
        $this->assertSame(150000, $pesanan->total_tagihan);
    }

    public function test_terlambat_dua_hari_denda_seratus_persen(): void
    {
        $pesanan = $this->buatPesanan(100000);

        $this->kembalikan($pesanan, '2026-12-12');

        $pesanan->refresh();
        $this->assertSame(2, $pesanan->hari_terlambat);
        $this->assertSame(100000, $pesanan->total_denda);
        $this->assertSame('Sudah Dikembalikan Terlambat', $pesanan->status_pengembalian);
    }

    public function test_beberapa_item_harga_berbeda_dihitung_per_item(): void
    {
        $jasA = $this->buatPesanan(100000);
        $jasB = $this->buatPesanan(200000);

        $this->kembalikan($jasA, '2026-12-12');
        $this->kembalikan($jasB, '2026-12-12');

        $this->assertSame(100000, $jasA->fresh()->total_denda);
        $this->assertSame(200000, $jasB->fresh()->total_denda);
        $this->assertSame(300000, (int) Pesanan::sum('total_denda'));
    }

    public function test_tanggal_kembali_berbeda_dihitung_masing_masing(): void
    {
        $jasA = $this->buatPesanan(100000);
        $jasB = $this->buatPesanan(100000);

        $this->kembalikan($jasA, '2026-12-11'); // 1 hari -> 50.000
        $this->kembalikan($jasB, '2026-12-12'); // 2 hari -> 100.000

        $this->assertSame(1, $jasA->fresh()->hari_terlambat);
        $this->assertSame(50000, $jasA->fresh()->total_denda);
        $this->assertSame(2, $jasB->fresh()->hari_terlambat);
        $this->assertSame(100000, $jasB->fresh()->total_denda);
    }

    public function test_denda_tidak_dihitung_ganda_setelah_dikembalikan(): void
    {
        $pesanan = $this->buatPesanan(100000);
        $this->kembalikan($pesanan, '2026-12-12');

        $dendaPertama = $pesanan->fresh()->total_denda;
        $this->assertSame(100000, $dendaPertama);

        // Percobaan kedua tidak boleh mengubah apa pun.
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.pesanan.selesai', $pesanan), [
                'tanggal_dikembalikan' => '2026-12-14',
            ])
            ->assertRedirect();

        $pesanan->refresh();
        $this->assertSame($dendaPertama, $pesanan->total_denda);
        $this->assertSame(2, $pesanan->hari_terlambat);

        // Model juga menolak perhitungan ulang.
        $this->assertFalse($pesanan->catatPengembalian(Carbon::parse('2026-12-14')));
    }

    public function test_total_tagihan_akhir_sesuai_harga_sewa_plus_denda(): void
    {
        $pesanan = $this->buatPesanan(175000);

        $this->kembalikan($pesanan, '2026-12-11');

        $pesanan->refresh();
        $this->assertSame(87500, $pesanan->total_denda);
        $this->assertSame(262500, $pesanan->total_tagihan);
        $this->assertSame($pesanan->total_harga + $pesanan->total_denda, $pesanan->total_tagihan);
    }

    public function test_tanggal_kembali_sebelum_jatuh_tempo_tetap_nol(): void
    {
        $pesanan = $this->buatPesanan(100000);

        $this->kembalikan($pesanan, '2026-12-08');

        $pesanan->refresh();
        $this->assertSame(0, $pesanan->hari_terlambat);
        $this->assertSame(0, $pesanan->total_denda);
    }

    public function test_dashboard_admin_menampilkan_statistik_denda(): void
    {
        $pesanan = $this->buatPesanan(100000);
        $this->kembalikan($pesanan, '2026-12-12');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Sistem Denda Keterlambatan')
            ->assertSee('Akumulasi denda (final)')
            ->assertSee($pesanan->kode_pesanan);
    }

    public function test_detail_pesanan_customer_menampilkan_rincian_denda(): void
    {
        $pesanan = $this->buatPesanan(100000);
        $this->kembalikan($pesanan, '2026-12-12');

        $this->actingAs($pesanan->user)
            ->get(route('pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Rincian Denda & Tagihan')
            ->assertSee('Total tagihan akhir')
            ->assertSee('Rp 200.000');
    }

    public function test_halaman_admin_pesanan_menampilkan_denda_dan_status(): void
    {
        $pesanan = $this->buatPesanan(100000);
        $this->kembalikan($pesanan, '2026-12-12');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee('Sudah Dikembalikan Terlambat')
            ->assertSee($pesanan->kode_pesanan);

        $this->actingAs($admin)
            ->get(route('admin.pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('Rincian Denda & Tagihan')
            ->assertSee('Total tagihan akhir')
            ->assertSee('Sudah Dikembalikan Terlambat');
    }
}
