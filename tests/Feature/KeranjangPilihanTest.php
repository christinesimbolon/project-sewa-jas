<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusPesanan;
use App\Models\Jas;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeranjangPilihanTest extends TestCase
{
    use RefreshDatabase;

    private function buatCustomer(): User
    {
        return User::factory()->create(['role' => Role::Customer]);
    }

    private function buatJas(string $nama, int $harga = 50000, int $stok = 5): Jas
    {
        // Slug "formal" tidak termasuk kategori tanpa stok, sehingga jalur
        // pengurangan stok ikut teruji.
        $kategori = Kategori::firstOrCreate(
            ['slug' => 'formal'],
            ['nama' => 'Formal'],
        );

        return Jas::create([
            'kategori_id' => $kategori->id,
            'nama' => $nama,
            'deskripsi' => 'Jas untuk pengujian keranjang.',
            'ukuran' => 'M,L,XL',
            'harga_sewa' => $harga,
            'stok' => $stok,
            'is_aktif' => true,
        ]);
    }

    private function buatKeranjang(User $user, Jas $jas, array $atribut = []): Keranjang
    {
        return Keranjang::create(array_merge([
            'user_id' => $user->id,
            'jas_id' => $jas->id,
            'ukuran' => 'M',
            'jumlah' => 1,
            'tanggal_mulai' => now()->addDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
        ], $atribut));
    }

    public function test_halaman_keranjang_menampilkan_checkbox_dan_ringkasan_nol(): void
    {
        $customer = $this->buatCustomer();
        $this->buatKeranjang($customer, $this->buatJas('Vest Putih Polos', 30000));
        $this->buatKeranjang($customer, $this->buatJas('Pantofel Hitam', 45000));

        $response = $this->actingAs($customer)->get('/keranjang');

        $response->assertOk();
        $response->assertSee('Pilih Semua');
        $response->assertSee('name="item_ids[]"', false);
        $response->assertSee('Jumlah barang dipilih');
        $response->assertSee('Rp 0');
        $response->assertSee('Centang minimal satu barang di daftar keranjang, atau klik');
    }

    public function test_checkout_hanya_memproses_barang_yang_dipilih_dan_sisanya_tetap_di_keranjang(): void
    {
        $customer = $this->buatCustomer();
        $vest = $this->buatJas('Vest Putih Polos', 30000);
        $pantofel = $this->buatJas('Pantofel Hitam Motif Biru', 45000);

        $itemVest = $this->buatKeranjang($customer, $vest);
        $itemPantofel = $this->buatKeranjang($customer, $pantofel);

        $response = $this->actingAs($customer)->post('/checkout', [
            'item_ids' => [$itemVest->id],
            'catatan' => 'Ambil sore',
        ]);

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/'.config('sewajas.whatsapp'), $response->headers->get('Location'));

        $pesan = rawurldecode($response->headers->get('Location'));
        $this->assertStringContainsString('Halo Admin Sewa Jas Tanjungpinang, saya mau tanya soal sewa jas.Haloo MinJas!', $pesan);
        $this->assertStringContainsString('Saya baru melakukan checkout di website dan ingin menanyakan terkait:', $pesan);
        $this->assertStringContainsString('1. Vest Putih Polos', $pesan);
        $this->assertStringContainsString('Ukuran: M', $pesan);
        $this->assertStringContainsString('Jumlah: 1 barang', $pesan);
        $this->assertStringContainsString('Harga sewa: Rp 30.000', $pesan);
        $this->assertStringContainsString('Apakah pesanannya masih tersedia Min? Mohon konfirmasinya, terima kasih.', $pesan);
        $this->assertStringNotContainsString('Pantofel Hitam Motif Biru', $pesan);
        $this->assertStringNotContainsString('Catatan:', $pesan);
        $this->assertStringNotContainsString('Total sewa:', $pesan);

        $this->assertDatabaseHas('pesanan', [
            'user_id' => $customer->id,
            'jas_id' => $vest->id,
            'jumlah' => 1,
            'total_harga' => 30000,
            'status' => StatusPesanan::Pending->value,
        ]);
        $this->assertDatabaseMissing('pesanan', [
            'user_id' => $customer->id,
            'jas_id' => $pantofel->id,
        ]);

        // Barang yang dipilih hilang dari keranjang, yang tidak dipilih tetap ada.
        $this->assertDatabaseMissing('keranjang', ['id' => $itemVest->id]);
        $this->assertDatabaseHas('keranjang', ['id' => $itemPantofel->id]);

        $this->assertSame(4, $vest->fresh()->stok);
        $this->assertSame(5, $pantofel->fresh()->stok);
        $this->assertNotContains($itemVest->id, session('keranjang_terpilih', []));
    }

    public function test_checkout_beberapa_barang_dipilih_menghitung_total_gabungan(): void
    {
        $customer = $this->buatCustomer();
        $vest = $this->buatJas('Vest Putih Polos', 30000);
        $pantofel = $this->buatJas('Pantofel Hitam Motif Biru', 45000);

        $itemVest = $this->buatKeranjang($customer, $vest);
        $itemPantofel = $this->buatKeranjang($customer, $pantofel);

        $response = $this->actingAs($customer)->post('/checkout', [
            'item_ids' => [$itemVest->id, $itemPantofel->id],
        ]);

        $response->assertRedirect();

        $pesan = rawurldecode($response->headers->get('Location'));
        $this->assertStringContainsString('1. Vest Putih Polos', $pesan);
        $this->assertStringContainsString('2. Pantofel Hitam Motif Biru', $pesan);
        $this->assertStringContainsString('Harga sewa: Rp 30.000', $pesan);
        $this->assertStringContainsString('Harga sewa: Rp 45.000', $pesan);
        $this->assertStringContainsString('Apakah pesanannya masih tersedia Min? Mohon konfirmasinya, terima kasih.', $pesan);

        $this->assertDatabaseCount('pesanan', 2);
        $this->assertDatabaseCount('keranjang', 0);
    }

    public function test_checkout_tanpa_memilih_barang_ditolak(): void
    {
        $customer = $this->buatCustomer();
        $this->buatKeranjang($customer, $this->buatJas('Vest Putih Polos', 30000));

        $this->actingAs($customer)
            ->post('/checkout', ['catatan' => 'Tanpa pilihan'])
            ->assertSessionHasErrors('item_ids');

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('keranjang', 1);
    }

    public function test_checkout_menolak_barang_milik_customer_lain(): void
    {
        $pemilik = $this->buatCustomer();
        $penyusup = $this->buatCustomer();

        $itemPemilik = $this->buatKeranjang($pemilik, $this->buatJas('Vest Putih Polos', 30000));

        $this->actingAs($penyusup)
            ->post('/checkout', ['item_ids' => [$itemPemilik->id]])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseHas('keranjang', ['id' => $itemPemilik->id]);
    }

    public function test_harga_pesanan_diambil_dari_database_bukan_input_browser(): void
    {
        $customer = $this->buatCustomer();
        $jas = $this->buatJas('Vest Putih Polos', 30000);
        $item = $this->buatKeranjang($customer, $jas);

        $this->actingAs($customer)->post('/checkout', [
            'item_ids' => [$item->id],
            'harga_sewa' => 1,
            'total_harga' => 1,
            'subtotal' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('pesanan', [
            'user_id' => $customer->id,
            'jas_id' => $jas->id,
            'total_harga' => 30000,
        ]);
    }

    public function test_pilihan_tersimpan_di_session_dan_bertahan_setelah_jumlah_diubah(): void
    {
        $customer = $this->buatCustomer();
        $itemA = $this->buatKeranjang($customer, $this->buatJas('Vest Putih Polos', 30000));
        $itemB = $this->buatKeranjang($customer, $this->buatJas('Pantofel Hitam', 45000));

        $this->actingAs($customer)
            ->post('/keranjang/pilih', ['item_ids' => [$itemA->id, $itemB->id]])
            ->assertRedirect();

        $this->assertEqualsCanonicalizing([$itemA->id, $itemB->id], session('keranjang_terpilih'));

        $this->actingAs($customer)
            ->patch('/keranjang/'.$itemA->id, ['jumlah' => 2])
            ->assertRedirect();

        $this->assertEqualsCanonicalizing([$itemA->id, $itemB->id], session('keranjang_terpilih'));

        $this->actingAs($customer)->get('/keranjang')->assertOk();
    }

    public function test_hapus_barang_hanya_menghapus_pilihannya_sendiri(): void
    {
        $customer = $this->buatCustomer();
        $itemA = $this->buatKeranjang($customer, $this->buatJas('Vest Putih Polos', 30000));
        $itemB = $this->buatKeranjang($customer, $this->buatJas('Pantofel Hitam', 45000));

        $this->actingAs($customer)->post('/keranjang/pilih', [
            'item_ids' => [$itemA->id, $itemB->id],
        ]);

        $this->actingAs($customer)
            ->delete('/keranjang/'.$itemA->id)
            ->assertRedirect();

        $this->assertEquals([$itemB->id], session('keranjang_terpilih'));
        $this->assertDatabaseMissing('keranjang', ['id' => $itemA->id]);
        $this->assertDatabaseHas('keranjang', ['id' => $itemB->id]);
    }

    public function test_pilih_tidak_bisa_memasukkan_barang_milik_customer_lain(): void
    {
        $pemilik = $this->buatCustomer();
        $penyusup = $this->buatCustomer();
        $itemPemilik = $this->buatKeranjang($pemilik, $this->buatJas('Vest Putih Polos', 30000));

        $this->actingAs($penyusup)
            ->post('/keranjang/pilih', ['item_ids' => [$itemPemilik->id]]);

        $this->assertSame([], session('keranjang_terpilih'));
    }

    public function test_checkout_menolak_tanggal_sewa_yang_sudah_lewat(): void
    {
        $customer = $this->buatCustomer();
        $item = $this->buatKeranjang($customer, $this->buatJas('Vest Putih Polos', 30000), [
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
        ]);

        $this->actingAs($customer)
            ->post('/checkout', ['item_ids' => [$item->id]])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseHas('keranjang', ['id' => $item->id]);
    }

    public function test_checkout_stok_kurang_tidak_membuat_pesanan(): void
    {
        $customer = $this->buatCustomer();
        $jas = $this->buatJas('Vest Putih Polos', 30000, 1);
        $item = $this->buatKeranjang($customer, $jas, ['jumlah' => 2]);

        $this->actingAs($customer)
            ->post('/checkout', ['item_ids' => [$item->id]])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseHas('keranjang', ['id' => $item->id]);
        $this->assertSame(1, $jas->fresh()->stok);
    }
}
