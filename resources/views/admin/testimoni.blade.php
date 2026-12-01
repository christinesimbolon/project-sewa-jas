@extends('layouts.admin')

@section('judul', 'Kelola Testimoni')
@section('subjudul', 'Isi testimoni langsung dari web — tampil otomatis di beranda.')

@section('isi')
<div class="admin-grid-sidebar">
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Testimoni dari Web</h2>
                <p class="muted">{{ $testimoni->total() }} testimoni tambahan tersimpan.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Rating</th>
                        <th>Testimoni</th>
                        <th>Tanggal</th>
                        <th class="th-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($testimoni as $item)
                        <tr>
                            <td>{{ $testimoni->firstItem() + $loop->index }}</td>
                            <td>
                                <strong>{{ $item->nama }}</strong>
                                @if($item->jas)
                                    <br><small class="muted">{{ $item->jas }}</small>
                                @endif
                            </td>
                            <td><span class="badge badge-warning">{{ $item->rating }}/5</span></td>
                            <td>{{ \Illuminate\Support\Str::limit($item->komentar, 90) }}</td>
                            <td>{{ optional($item->tanggal)->format('d/m/Y') ?? '-' }}</td>
                            <td>
                                <div class="table-actions">
                                    <form method="POST" action="{{ route('admin.testimoni.destroy', $item) }}" onsubmit="return confirm('Hapus testimoni dari {{ $item->nama }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-ghost btn-xs text-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty">Belum ada testimoni tambahan. Isi lewat formulir di samping.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $testimoni->links('vendor.pagination.custom') }}
    </section>

    <aside class="panel">
        <div class="panel-head">
            <div>
                <h2>Tambah Testimoni</h2>
                <p class="muted">Salin ulasan dari Google Maps atau tulis langsung di sini.</p>
            </div>
        </div>

        <form class="form" method="POST" action="{{ route('admin.testimoni.store') }}">
            @csrf

            <div class="field">
                <label for="nama">Nama pelanggan <span class="required">*</span></label>
                <input id="nama" name="nama" value="{{ old('nama') }}" maxlength="80" placeholder="Contoh: Budi Santoso" required>
            </div>

            <div class="field">
                <label for="jas">Nama jas (opsional)</label>
                <input id="jas" name="jas" value="{{ old('jas') }}" maxlength="80" placeholder="Contoh: Jas Hitam Best Seller">
                <small class="field-help">Kosongkan jika tidak ingin menampilkan nama jas.</small>
            </div>

            <div class="field">
                <label for="rating">Rating <span class="required">*</span></label>
                <select id="rating" name="rating" required>
                    @for($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" @selected((int) old('rating', 5) === $i)>{{ $i }} bintang</option>
                    @endfor
                </select>
            </div>

            <div class="field">
                <label for="komentar">Isi testimoni <span class="required">*</span></label>
                <textarea id="komentar" name="komentar" rows="5" maxlength="600" placeholder="Tulis ulasan pelanggan..." required>{{ old('komentar') }}</textarea>
            </div>

            <div class="field">
                <label for="tanggal">Tanggal (opsional)</label>
                <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}">
            </div>

            <button class="btn btn-primary btn-block" type="submit">Simpan Testimoni</button>
        </form>
    </aside>
</div>
@endsection
