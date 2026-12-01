@extends('layouts.admin')
@section('judul', 'Kelola Pesanan')
@section('isi')
<div class="filter">
    <a href="{{ route('admin.pesanan.index') }}" class="{{ request('status') ? '' : 'aktif' }}">Semua</a>
    @foreach(['Menunggu Pembayaran', 'Menunggu Verifikasi', 'Disewa', 'Selesai', 'Dibatalkan'] as $s)
        <a href="?status={{ urlencode($s) }}" class="{{ request('status') == $s ? 'aktif' : '' }}">{{ $s }}</a>
    @endforeach
</div>
<table>
    <tr><th>ID</th><th>Pelanggan</th><th>Jas</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
    @forelse($pesanan as $p)
    <tr>
        <td>#{{ $p->id }}</td><td>{{ $p->user->name }}</td><td>{{ $p->jas->nama }} × {{ $p->jumlah }}@if($p->ukuran) <small>({{ $p->ukuran }})</small>@endif</td>
        <td>{{ $p->tanggal_sewa->format('d/m/Y') }} - {{ $p->tanggal_kembali->format('d/m/Y') }}</td>
        <td>Rp {{ number_format($p->total_harga, 0, ',', '.') }}</td>
        <td><span class="badge {{ Str::slug($p->status) }}">{{ $p->status }}</span></td>
        <td>
            @if(in_array($p->status, ['Menunggu Pembayaran', 'Menunggu Verifikasi']))
                <form method="POST" action="{{ route('admin.pesanan.batal', $p) }}" onsubmit="return confirm('Batalkan pesanan ini?')">@csrf
                    <button class="btn small outline">Batalkan</button></form>
            @elseif($p->status === 'Disewa')
                <form method="POST" action="{{ route('admin.pesanan.kembali', $p) }}" onsubmit="return confirm('Tandai jas sudah dikembalikan?')">@csrf
                    <button class="btn small">Tandai Dikembalikan</button></form>
            @else - @endif
        </td>
    </tr>
    @empty<tr><td colspan="7">Belum ada pesanan</td></tr>@endforelse
</table>
<p><small>Batalkan hanya untuk pesanan yang belum Disewa. Tandai Dikembalikan mengisi tanggal kembali, mengubah status jadi Selesai, dan menambah stok.</small></p>
@endsection
