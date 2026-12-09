@extends('layouts.admin')

@section('judul', 'Pengeluaran')
@section('subjudul', 'Catat pengeluaran toko agar laporan laba dihitung otomatis.')

@section('isi')
<div class="toolbar">
    <form class="toolbar-filters" method="GET" action="{{ route('admin.pengeluaran.index') }}">
        <div class="field">
            <label class="sr-only" for="dari">Dari</label>
            <input id="dari" type="date" name="dari" value="{{ request('dari') }}">
        </div>
        <div class="field">
            <label class="sr-only" for="sampai">Sampai</label>
            <input id="sampai" type="date" name="sampai" value="{{ request('sampai') }}">
        </div>
        <button class="btn btn-outline btn-sm" type="submit">Filter</button>
        @if(request()->hasAny(['dari', 'sampai']))
            <a class="text-link" href="{{ route('admin.pengeluaran.index') }}">Reset</a>
        @endif
    </form>
    <a class="btn btn-outline btn-sm" href="{{ route('admin.ekspor.keuangan', array_filter(request()->only('dari', 'sampai'))) }}">Ekspor Spreadsheet</a>
</div>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Tambah Pengeluaran</h2>
            <p class="muted">Total pengeluaran pada filter ini: <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></p>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.pengeluaran.store') }}" class="form">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="tanggal">Tanggal</label>
                <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required>
            </div>
            <div class="field">
                <label for="kategori">Kategori</label>
                <input id="kategori" name="kategori" value="{{ old('kategori') }}" placeholder="Inventory, Variabel, Laundry..." required>
            </div>
            <div class="field">
                <label for="keterangan">Keterangan</label>
                <input id="keterangan" name="keterangan" value="{{ old('keterangan') }}" placeholder="Contoh: Beli jas, rok, dll">
            </div>
            <div class="field">
                <label for="jumlah">Jumlah (Rp)</label>
                <input id="jumlah" type="number" name="jumlah" min="1" value="{{ old('jumlah') }}" required>
            </div>
        </div>
        <button class="btn btn-primary btn-sm" type="submit">Simpan Pengeluaran</button>
    </form>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Keterangan</th>
                    <th>Jumlah</th>
                    <th class="th-actions">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pengeluaran as $item)
                    <tr>
                        <td>{{ $item->tanggal->format('d/m/Y') }}</td>
                        <td>{{ $item->kategori }}</td>
                        <td>{{ $item->keterangan ?: '-' }}</td>
                        <td>Rp {{ number_format($item->jumlah, 0, ',', '.') }}</td>
                        <td>
                            <a class="btn btn-outline btn-xs" href="{{ route('admin.pengeluaran.edit', $item) }}">Ubah</a>
                            <form method="POST" action="{{ route('admin.pengeluaran.destroy', $item) }}" style="display:inline" onsubmit="return confirm('Hapus pengeluaran ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-ghost btn-xs text-danger" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="table-empty">Belum ada pengeluaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $pengeluaran->links('vendor.pagination.custom') }}</div>
</section>
@endsection
