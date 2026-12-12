<?php

namespace Tests\Feature;

use App\Models\Jas;
use App\Models\Kategori;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KategoriBerandaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
    }

    private function buatKategoriDenganJas(string $nama): Kategori
    {
        $kategori = Kategori::create(['nama' => $nama]);

        Jas::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Produk '.$nama,
            'ukuran' => 'S,M,L',
            'harga_sewa' => 50000,
            'stok' => 5,
            'is_aktif' => true,
        ]);

        return $kategori;
    }

    public function test_kartu_kategori_beranda_memakai_foto_yang_sesuai(): void
    {
        foreach (['Bross', 'Celana/Rok', 'Dasi', 'Jas Formal', 'Kemeja', 'Pantofel', 'Vest'] as $nama) {
            $this->buatKategoriDenganJas($nama);
        }

        $response = $this->get('/');

        $response->assertOk();

        foreach ([
            'bross' => 'img/kategori/bross.webp',
            'celana-rok' => 'img/kategori/celana-rok.webp',
            'dasi' => 'img/kategori/dasi.webp',
            'jas-formal' => 'img/kategori/jas-formal.webp',
            'kemeja' => 'img/kategori/kemeja.webp',
            'pantofel' => 'img/kategori/pantofel.webp',
            'vest' => 'img/kategori/vest.webp',
        ] as $file) {
            $this->assertFileExists(public_path($file));
            $response->assertSee($file);
        }

        $this->assertSame('img/kategori/vest.webp', (new Kategori(['nama' => 'Vest']))->gambar);
    }

    public function test_kategori_tanpa_foto_memakai_fallback_inisial(): void
    {
        $this->buatKategoriDenganJas('Topi');

        $this->assertNull((new Kategori(['nama' => 'Topi']))->gambar);

        $response = $this->get('/');

        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/<span class="category-icon"[^>]*>\s*T\s*<\/span>/',
            $response->getContent(),
        );
    }
}
