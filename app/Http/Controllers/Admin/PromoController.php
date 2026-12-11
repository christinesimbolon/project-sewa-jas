<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PromoRequest;
use App\Models\Promo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PromoController extends Controller
{
    public function index(Request $request): View
    {
        $promo = Promo::latest()->get();
        $edit = $request->filled('edit') ? Promo::find($request->integer('edit')) : null;

        return view('admin.promo', compact('promo', 'edit'));
    }

    public function store(PromoRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_aktif'] = $request->boolean('is_aktif');
        $data['gambar'] = $request->file('gambar')->store('promo', 'public');

        Promo::create($data);

        return redirect()->route('admin.promo.index')->with('sukses', 'Promo berhasil ditambahkan.');
    }

    public function update(PromoRequest $request, Promo $promo): RedirectResponse
    {
        $data = $request->validated();
        $data['is_aktif'] = $request->boolean('is_aktif');

        if ($request->hasFile('gambar')) {
            if ($promo->gambar) {
                Storage::disk('public')->delete($promo->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('promo', 'public');
        } else {
            unset($data['gambar']);
        }

        $promo->update($data);

        return redirect()->route('admin.promo.index')->with('sukses', 'Promo berhasil diperbarui.');
    }

    public function destroy(Promo $promo): RedirectResponse
    {
        if ($promo->gambar) {
            Storage::disk('public')->delete($promo->gambar);
        }

        $promo->delete();

        return redirect()->route('admin.promo.index')->with('sukses', 'Promo berhasil dihapus.');
    }
}