@extends('layouts.app')

@section('title', 'Keranjang — Sewajas.tanjungpinang')

@section('isi')
<section class="page-hero page-hero-compact">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('beranda') }}">Beranda</a>
            <span>/</span>
            <a href="{{ route('katalog') }}">Katalog</a>
            <span>/</span>
            <span>Keranjang</span>
        </nav>
        <h1>Keranjang Sewa</h1>
        <p>Periksa kembali item, ukuran, dan tanggal sewa sebelum checkout.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        @if($items->isEmpty())
            <div class="empty-state">
                <span class="empty-icon" aria-hidden="true">&#128717;</span>
                <strong>Keranjangmu masih kosong</strong>
                <p>Yuk pilih jas yang cocok untuk acaramu terlebih dahulu. Kalau sudah checkout, buka Pesanan Saya untuk memilih pembayaran.</p>
                <a class="btn btn-primary" href="{{ route('katalog') }}">Lihat Katalog</a>
                @auth
                    @if(auth()->user()->isCustomer())
                        <a class="btn btn-outline" href="{{ route('pesanan.index') }}">Pesanan Saya &amp; Pembayaran</a>
                    @endif
                @endauth
            </div>
        @else
            <div class="cart-layout">
                <div class="cart-list">
                    @foreach($items as $item)
                        <article class="cart-item">
                            <a class="cart-thumb" href="{{ route('jas.detail', $item->jas) }}">
                                @if($item->jas->gambar_url)
                                    <img src="{{ $item->jas->gambar_url }}" alt="{{ $item->jas->nama }}">
                                @else
                                    <span class="cart-placeholder">PW</span>
                                @endif
                            </a>

                            <div class="cart-info">
                                <span class="badge badge-info">{{ $item->jas->kategori->nama }}</span>
                                <h3><a href="{{ route('jas.detail', $item->jas) }}">{{ $item->jas->nama }}</a></h3>
                                <p class="muted">
                                    Ukuran <strong>{{ $item->ukuran }}</strong> &middot;
                                    Rp {{ number_format($item->jas->hargaUntukUkuran($item->ukuran), 0, ',', '.') }} / 24 Jam
                                    @if(\App\Models\Jas::tambahanUkuran($item->ukuran) > 0)
                                        <small>(termasuk tambahan ukuran Rp {{ number_format(\App\Models\Jas::tambahanUkuran($item->ukuran), 0, ',', '.') }})</small>
                                    @endif
                                </p>
                                <p class="cart-dates">
                                    {{ $item->tanggal_mulai->format('d M Y') }} &ndash; {{ $item->tanggal_selesai->format('d M Y') }}
                                    <span>({{ $item->lama_sewa }} hari)</span>
                                </p>

                                <div class="cart-item-actions">
                                    <form class="qty-form" method="POST" action="{{ route('keranjang.update', $item) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" name="jumlah" value="{{ max(1, $item->jumlah - 1) }}" aria-label="Kurangi jumlah" @disabled($item->jumlah <= 1)>&minus;</button>
                                        <span aria-live="polite">{{ $item->jumlah }}</span>
                                        <button type="submit" name="jumlah" value="{{ min(10, $item->jumlah + 1) }}" aria-label="Tambah jumlah" @disabled(! $item->jas->tanpaStok() && $item->jumlah >= min(10, $item->jas->stok))>+</button>
                                    </form>

                                    <form method="POST" action="{{ route('keranjang.destroy', $item) }}" onsubmit="return confirm('Hapus {{ $item->jas->nama }} dari keranjang?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="link-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </div>

                            <div class="cart-subtotal">
                                <span>Subtotal</span>
                                <strong>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</strong>
                            </div>
                        </article>
                    @endforeach

                    <div class="cart-list-footer">
                        <a class="text-link" href="{{ route('katalog') }}">&larr; Lanjut pilih jas</a>
                        <form method="POST" action="{{ route('keranjang.kosongkan') }}" onsubmit="return confirm('Kosongkan seluruh keranjang?')">
                            @csrf
                            @method('DELETE')
                            <button class="link-danger" type="submit">Kosongkan keranjang</button>
                        </form>
                    </div>
                </div>

                <aside class="cart-summary">
                    <h2>Ringkasan Pesanan</h2>
                    <dl>
                        <div><dt>Jumlah item</dt><dd>{{ $items->sum('jumlah') }} jas</dd></div>
                        <div><dt>Total sewa</dt><dd>Rp {{ number_format($total, 0, ',', '.') }}</dd></div>
                    </dl>
                    <p class="summary-note">Harga dihitung otomatis berdasarkan durasi sewa dan jumlah jas. Setiap item akan menjadi satu pesanan. Setelah checkout, kamu akan diarahkan ke WhatsApp untuk menanyakan ketersediaan pesanan ke admin. Setelah dikonfirmasi, buka <strong>Pesanan Saya</strong> lalu klik <strong>Bayar Sekarang</strong> untuk memilih QRIS atau Cash di Toko.</p>

                    <form method="POST" action="{{ route('checkout') }}" class="form">
                        @csrf
                        <div class="field">
                            <label for="catatan">Catatan untuk admin <span class="optional">(opsional)</span></label>
                            <textarea id="catatan" name="catatan" rows="3" maxlength="500" placeholder="Contoh: ambil jas jam 14.00">{{ old('catatan') }}</textarea>
                        </div>
                        <button class="btn btn-primary btn-block btn-lg" type="submit">Checkout &amp; Konfirmasi via WhatsApp</button>
                    </form>

                    <div class="summary-contact">
                        <strong>Butuh bantuan?</strong>
                        <a class="wa-inline" href="https://wa.me/{{ config('sewajas.whatsapp') }}?text={{ rawurlencode(config('sewajas.whatsapp_text')) }}" target="_blank" rel="noopener">@include('partials.whatsapp-icon') Chat admin via WhatsApp</a>
                    </div>
                </aside>
            </div>
        @endif
    </div>
</section>
@endsection
