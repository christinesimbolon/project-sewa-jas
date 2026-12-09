<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengeluaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengeluaranController extends Controller
{
    public function index(Request $request): View
    {
        $query = Pengeluaran::query()
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('tanggal', '>=', $request->input('dari')))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tanggal', '<=', $request->input('sampai')));

        $pengeluaran = $query->latest('tanggal')->latest('id')->paginate(15)->withQueryString();
        $total = (clone $query)->sum('jumlah');

        return view('admin.pengeluaran.index', compact('pengeluaran', 'total'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'kategori' => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ], [
            'jumlah.min' => 'Jumlah pengeluaran harus lebih dari 0.',
        ]);

        Pengeluaran::create($data);

        return back()->with('sukses', 'Pengeluaran berhasil dicatat.');
    }

    public function edit(Pengeluaran $pengeluaran): View
    {
        return view('admin.pengeluaran.edit', compact('pengeluaran'));
    }

    public function update(Request $request, Pengeluaran $pengeluaran): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'kategori' => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $pengeluaran->update($data);

        return redirect()->route('admin.pengeluaran.index')->with('sukses', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Pengeluaran $pengeluaran): RedirectResponse
    {
        $pengeluaran->delete();

        return back()->with('sukses', 'Pengeluaran dihapus.');
    }
}
