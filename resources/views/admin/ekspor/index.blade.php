@extends('layouts.admin')

@section('judul', 'Ekspor Harian')
@section('subjudul', 'File ekspor otomatis dibuat setiap hari pukul 23.59 WIB.')

@section('isi')
<div class="toolbar">
    <form method="POST" action="{{ route('admin.ekspor.jalankan') }}">
        @csrf
        <button class="btn btn-primary btn-sm" type="submit">Buat Ekspor Sekarang</button>
    </form>
</div>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Daftar Ekspor</h2>
            <p class="muted">Setiap tanggal berisi file Excel (<code>.xlsx</code>) pesanan, pengguna, pembayaran, dan laporan harian yang sudah diformat rapi. Klik unduh untuk membukanya di Excel.</p>
        </div>
    </div>

    @forelse($folderEkspor as $tanggal => $files)
        <div class="export-group">
            <h3>{{ \Illuminate\Support\Carbon::parse($tanggal)->format('d M Y') }}</h3>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama File</th>
                            <th>Ukuran</th>
                            <th class="th-actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($files as $file)
                            <tr>
                                <td>{{ $file['nama'] }}</td>
                                <td>{{ $file['ukuran'] }}</td>
                                <td><a class="btn btn-outline btn-xs" href="{{ $file['url'] }}">Unduh</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <p class="muted">Belum ada file ekspor. Klik <strong>Buat Ekspor Sekarang</strong> untuk membuatnya, atau tunggu jadwal harian pukul 23.59 WIB.</p>
    @endforelse
</section>
@endsection
