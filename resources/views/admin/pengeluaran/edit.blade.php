@extends('layouts.admin')

@section('judul', 'Ubah Pengeluaran')
@section('subjudul', 'Perbarui catatan pengeluaran toko.')

@section('isi')
<section class="panel">
    <form method="POST" action="{{ route('admin.pengeluaran.update', $pengeluaran) }}" class="form">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <div class="field">
                <label for="tanggal">Tanggal</label>
                <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', $pengeluaran->tanggal->toDateString()) }}" required>
            </div>
            <div class="field">
                <label for="kategori">Kategori</label>
                <input id="kategori" name="kategori" value="{{ old('kategori', $pengeluaran->kategori) }}" required>
            </div>
            <div class="field">
                <label for="keterangan">Keterangan</label>
                <input id="keterangan" name="keterangan" value="{{ old('keterangan', $pengeluaran->keterangan) }}">
            </div>
            <div class="field">
                <label for="jumlah">Jumlah (Rp)</label>
                <input id="jumlah" type="number" name="jumlah" min="1" value="{{ old('jumlah', $pengeluaran->jumlah) }}" required>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary btn-sm" type="submit">Simpan Perubahan</button>
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.pengeluaran.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection
