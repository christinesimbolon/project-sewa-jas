@extends('layouts.app')

@section('title', 'Halaman Tidak Ditemukan — Sewa Jas Tanjungpinang')

@section('isi')
<section class="section">
    <div class="container empty-state" style="max-width: 640px; margin: 0 auto; text-align: center; padding: 64px 24px;">
        <span class="eyebrow">Error 404</span>
        <h1 style="margin: 10px 0 14px;">Halaman tidak ditemukan</h1>
        <p class="muted" style="margin-bottom: 24px;">
            Alamat yang kamu buka tidak tersedia atau sudah dipindahkan.
            Cek kembali tautannya, atau lanjut dari halaman berikut.
        </p>
        <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: center;">
            <a class="btn btn-primary" href="{{ route('beranda') }}">Kembali ke Beranda</a>
            <a class="btn btn-outline" href="{{ route('katalog') }}">Lihat Katalog</a>
            @auth
                @if(auth()->user()->isCustomer())
                    <a class="btn btn-ghost" href="{{ route('pesanan.index') }}">Pesanan Saya</a>
                @endif
            @endauth
        </div>
    </div>
</section>
@endsection
