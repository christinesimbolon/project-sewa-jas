@extends('layouts.admin')

@section('judul', 'Promo Bulan Ini')
@section('subjudul', 'Ganti banner promo dari sini — tampil otomatis di beranda tanpa ubah kode.')

@section('isi')
@php($mengedit = $edit && $edit->exists)

<div class="admin-grid-sidebar">
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Daftar Promo</h2>
                <p class="muted">{{ $promo->count() }} promo tersimpan. Hanya yang aktif dan masih dalam rentang tanggal yang tampil di beranda.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Banner</th>
                        <th>Judul</th>
                        <th>Periode</th>
                        <th>Status</th>
                        <th class="th-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($promo as $item)
                        <tr>
                            <td>
                                <div class="table-thumb promo-thumb">
                                    @if($item->gambar_url)
                                        <img src="{{ $item->gambar_url }}" alt="Banner {{ $item->judul }}">
                                    @else
                                        <span>-</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <strong>{{ $item->judul }}</strong>
                                @if($item->deskripsi)
                                    <br><small class="muted">{{ \Illuminate\Support\Str::limit($item->deskripsi, 70) }}</small>
                                @endif
                            </td>
                            <td>
                                @if($item->tanggal_mulai || $item->tanggal_selesai)
                                    {{ optional($item->tanggal_mulai)->format('d/m/Y') ?? 'Sekarang' }}
                                    &ndash;
                                    {{ optional($item->tanggal_selesai)->format('d/m/Y') ?? 'Tanpa batas' }}
                                @else
                                    <span class="muted">Tanpa batas waktu</span>
                                @endif
                            </td>
                            <td>
                                @if($item->sedang_berlaku)
                                    <span class="badge badge-success">Tampil</span>
                                @elseif(!$item->is_aktif)
                                    <span class="badge badge-muted">Nonaktif</span>
                                @elseif($item->tanggal_mulai && $item->tanggal_mulai->isFuture())
                                    <span class="badge badge-info">Dijadwalkan</span>
                                @else
                                    <span class="badge badge-warning">Berakhir</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-outline btn-xs" href="{{ route('admin.promo.index', ['edit' => $item->id]) }}#form-promo">Ubah</a>
                                    <form method="POST" action="{{ route('admin.promo.destroy', $item) }}" onsubmit="return confirm('Hapus promo {{ $item->judul }}? Banner-nya ikut terhapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-ghost btn-xs text-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-empty">Belum ada promo. Tambahkan lewat formulir di samping — section "Promo Bulan Ini" baru tampil di beranda setelah ada promo yang aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <aside class="panel" id="form-promo">
        <div class="panel-head">
            <div>
                <h2>{{ $mengedit ? 'Ubah Promo' : 'Tambah Promo' }}</h2>
                <p class="muted">{{ $mengedit ? 'Kosongkan banner jika tidak ingin menggantinya.' : 'Unggah banner sesuai promo yang sedang berlangsung.' }}</p>
            </div>
        </div>

        <form class="form" method="POST" enctype="multipart/form-data"
              action="{{ $mengedit ? route('admin.promo.update', $edit) : route('admin.promo.store') }}">
            @csrf
            @if($mengedit)
                @method('PUT')
            @endif

            <div class="field">
                <label for="judul">Judul promo <span class="required">*</span></label>
                <input id="judul" name="judul" value="{{ old('judul', $edit?->judul) }}" maxlength="120" placeholder="Contoh: Diskon Wisuda Desember" required>
            </div>

            <div class="field">
                <label for="deskripsi">Deskripsi (opsional)</label>
                <textarea id="deskripsi" name="deskripsi" rows="4" maxlength="1000" placeholder="Syarat dan keterangan singkat promo...">{{ old('deskripsi', $edit?->deskripsi) }}</textarea>
            </div>

            <div class="field">
                <label for="gambar">Banner promo @unless($mengedit)<span class="required">*</span>@endunless</label>
                <div class="image-preview promo-preview" id="imagePreview">
                    @if($edit?->gambar_url)
                        <img src="{{ $edit->gambar_url }}" alt="Banner {{ $edit->judul }}">
                    @else
                        <span>Belum ada banner</span>
                    @endif
                </div>
                <input id="gambar" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" @required(!$mengedit)>
                <small class="field-help">JPG, PNG, atau WEBP. Maksimal 2 MB. Rasio ideal lebar (16:9).</small>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="tanggal_mulai">Tanggal mulai</label>
                    <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', optional($edit?->tanggal_mulai)->toDateString()) }}">
                </div>
                <div class="field">
                    <label for="tanggal_selesai">Tanggal selesai</label>
                    <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', optional($edit?->tanggal_selesai)->toDateString()) }}">
                </div>
            </div>
            <small class="field-help">Kosongkan tanggal mulai agar langsung berlaku, atau tanggal selesai agar tanpa batas akhir.</small>

            <label class="checkbox">
                <input type="hidden" name="is_aktif" value="0">
                <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $mengedit ? $edit->is_aktif : true))>
                <span>Tampilkan promo di beranda</span>
            </label>

            <button class="btn btn-primary btn-block" type="submit">{{ $mengedit ? 'Simpan Perubahan' : 'Tambah Promo' }}</button>
            @if($mengedit)
                <a class="btn btn-ghost btn-block" href="{{ route('admin.promo.index') }}">Batal</a>
            @endif
        </form>
    </aside>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const input = document.getElementById('gambar');
        const preview = document.getElementById('imagePreview');
        if (!input || !preview) return;

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) return;
            const url = URL.createObjectURL(file);
            preview.innerHTML = '<img src="' + url + '" alt="Pratinjau banner">';
        });
    })();
</script>
@endpush