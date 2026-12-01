<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TestimoniManual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestimoniController extends Controller
{
    public function index(): View
    {
        $testimoni = TestimoniManual::orderByDesc('tanggal')->orderByDesc('id')->paginate(10);

        return view('admin.testimoni', compact('testimoni'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['required', 'string', 'max:600'],
            'jas' => ['nullable', 'string', 'max:80'],
            'tanggal' => ['nullable', 'date'],
        ], [], [
            'nama' => 'nama pelanggan',
            'rating' => 'rating',
            'komentar' => 'isi testimoni',
            'jas' => 'nama jas',
            'tanggal' => 'tanggal',
        ]);

        TestimoniManual::create($data);

        return redirect()->route('admin.testimoni.index')
            ->with('sukses', 'Testimoni berhasil ditambahkan dan langsung tampil di beranda.');
    }

    public function destroy(TestimoniManual $testimoni): RedirectResponse
    {
        $testimoni->delete();

        return back()->with('sukses', 'Testimoni berhasil dihapus.');
    }
}
