<?php

namespace App\Http\Controllers;

use App\Models\Jas;
use App\Models\TestimoniManual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Testimoni yang diisi langsung oleh pengunjung website (tanpa login).
 * Data disimpan ke tabel testimoni_manual dan langsung tampil di beranda.
 */
class TestimoniPublikController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
            'jas' => ['nullable', 'string', Rule::in(Jas::aktif()->pluck('nama')->all())],
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['required', 'string', 'min:10', 'max:600'],
            'website' => ['prohibited'],
        ], [], [
            'nama' => 'nama',
            'jas' => 'jas',
            'rating' => 'rating',
            'komentar' => 'isi testimoni',
        ]);

        TestimoniManual::create([
            'nama' => trim($data['nama']),
            'jas' => $data['jas'] ?? null,
            'rating' => (int) $data['rating'],
            'komentar' => trim($data['komentar']),
            'tanggal' => now()->toDateString(),
        ]);

        return redirect()
            ->route('beranda')
            ->with('sukses', 'Terima kasih! Testimoni kamu sudah tampil di website.')
            ->withFragment('testimoni');
    }
}
