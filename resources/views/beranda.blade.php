@extends('layouts.app')

@section('title', 'Sewa Jas Tanjungpinang — Jas Best Seller, Vest & Dasi')

@section('body_class', 'page-beranda')

@section('isi')
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <h1>Tampil <em>Elegan</em> di Setiap Momen Spesial</h1>
            <p>Sewa jas di Tanjungpinang dengan koleksi terlengkap, mulai dari berbagai pilihan warna dan ukuran.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="{{ route('katalog') }}">Lihat Katalog</a>
                <a class="btn btn-outline" href="#best-seller">Best Seller</a>
            </div>
            <div class="hero-stats">
                <div><strong>500+</strong><span>Pelanggan puas</span></div>
                <div><strong>3</strong><span>Pilihan warna favorit</span></div>
                <div><strong>4.8/5</strong><span>Rating pelanggan</span></div>
            </div>
        </div>

        <div class="hero-visual">
            <div class="hero-frame hero-photo">
                <img src="{{ asset('img/hero-sewa-jas.jpg?v=2') }}" alt="Koleksi jas Sewa Jas Tanjungpinang">
            </div>
            <div class="hero-card hero-card-top">
                <span class="hero-card-icon">&#10003;</span>
                <div><strong>Bersih &amp; wangi</strong><small>Siap pakai dan dikembalikan tidak perlu di cuci</small></div>
            </div>
            <div class="hero-card hero-card-bottom">
                <span class="hero-card-icon">&#9733;</span>
                <div><strong>4.8 dari 5</strong><small>Ulasan pelanggan asli</small></div>
            </div>
        </div>
    </div>
</section>

<section class="feature-strip">
    <div class="container feature-grid">
        <div class="feature-item">
            <span class="feature-icon">&#10003;</span>
            <div><strong>Selalu Bersih</strong><p>Dicuci dan disetrika sebelum diserahkan.</p></div>
        </div>
        <div class="feature-item">
            <span class="feature-icon">&#9201;</span>
            <div><strong>Fleksibel</strong><p>Sewa harian, ambil langsung di toko.</p></div>
        </div>
        <div class="feature-item">
            <span class="feature-icon">&#9733;</span>
            <div><strong>Ukuran lengkap</strong><p>Tersedia ukuran S sampai XXXL.</p></div>
        </div>
        <div class="feature-item">
            <span class="feature-icon">&#128179;</span>
            <div><strong>Bayar mudah</strong><p>QRIS atau cash di toko.</p></div>
        </div>
    </div>
</section>

@if($promo->isNotEmpty())
<section class="section promo-section" id="promo">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Penawaran spesial</span>
                <h2>Promo Bulan Ini</h2>
            </div>
        </div>

        <div class="promo-list promo-count-{{ min($promo->count(), 3) }}">
            @foreach($promo as $item)
                <article class="promo-card">
                    <div class="promo-media">
                        <img src="{{ $item->gambar_url }}" alt="Banner promo {{ $item->judul }}" loading="lazy">
                    </div>
                    <div class="promo-body">
                        <h3>{{ $item->judul }}</h3>
                        @if($item->deskripsi)
                            <p>{{ $item->deskripsi }}</p>
                        @endif
                        @if($item->tanggal_selesai)
                            <small class="promo-periode">Berlaku sampai {{ $item->tanggal_selesai->format('d/m/Y') }}</small>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section" id="kategori">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Kategori</span>
                <h2>Temukan jas sesuai acaramu</h2>
            </div>
            <a class="btn btn-primary btn-sm" href="{{ route('katalog') }}">Lihat semua koleksi &rarr;</a>
        </div>

        <div class="category-grid">
            @forelse($kategori as $item)
                <a class="category-card" href="{{ route('katalog', ['kategori' => $item->slug]) }}">
                    <span class="category-icon" aria-hidden="true">
                        @if($item->gambar)
                            <img src="{{ asset($item->gambar) }}" alt="" width="48" height="48" loading="lazy" decoding="async">
                        @else
                            {{ strtoupper(substr($item->nama, 0, 1)) }}
                        @endif
                    </span>
                    <span class="category-info">
                        <strong>{{ $item->nama }}</strong>
                        <small>{{ $item->jas_count }} koleksi tersedia</small>
                    </span>
                    <span class="category-arrow" aria-hidden="true">&rarr;</span>
                </a>
            @empty
                <p class="muted">Belum ada kategori yang tersedia.</p>
            @endforelse
        </div>
    </div>
</section>

<section class="section section-cream" id="testimoni">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Ulasan Google Maps</span>
                <h2>Apa Kata Pelanggan MinJas?</h2>
                <p class="section-sub">Ulasan asli pelanggan MinJas di Google Maps. MinJas hanya menampilkan ulasan bintang 4 ke atas.</p>
            </div>
            <a class="text-link" href="{{ config('sewajas.google_maps_review') }}" target="_blank" rel="noopener">Lihat di Google Maps &rarr;</a>
        </div>

        <div class="testimonial-grid">
            @forelse($testimoni as $item)
                @php($rating = (int) ($item['rating'] ?? 5))
                <article class="testimonial-card">
                    <div class="testimonial-head">
                        <div class="stars" aria-label="Rating {{ $rating }} dari 5">
                            @for($i = 1; $i <= 5; $i++)
                                <span class="{{ $i <= $rating ? 'filled' : '' }}">&#9733;</span>
                            @endfor
                        </div>
                        <span class="testimonial-source">{{ $item['sumber'] ?? 'MinJas' }}</span>
                    </div>
                    <p>&ldquo;{{ $item['komentar'] }}&rdquo;</p>
                    <footer>
                        <span class="avatar">{{ strtoupper(substr($item['nama'], 0, 1)) }}</span>
                        <div>
                            <strong>{{ $item['nama'] }}</strong>
                            <small>
                                @if(! empty($item['jas']))
                                    {{ $item['jas'] }} &middot;
                                @endif
                                @if(! empty($item['tanggal']))
                                    {{ $item['tanggal']->format('d/m/Y') }}
                                @else
                                    Pelanggan MinJas
                                @endif
                            </small>
                        </div>
                    </footer>
                </article>
            @empty
                <div class="empty-state">
                    <strong>Belum ada ulasan bintang 4 ke atas.</strong>
                    <p>Ulasan pelanggan akan tampil otomatis dari Google Maps.</p>
                </div>
            @endforelse
        </div>

        <div class="testimoni-google">
            <div class="testimoni-map">
                <iframe
                    title="Lokasi MinJas Sewa Jas Tanjungpinang di Google Maps"
                    src="{{ config('sewajas.google_maps_embed') }}"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen></iframe>
            </div>
            <div class="testimoni-google-copy">
                <span class="eyebrow">Kunjungi toko</span>
                <h3>Sewa Jas Tanjungpinang</h3>
                <p>Baca ulasan lengkap dan tinggalkan penilaianmu langsung di Google Maps.</p>
                <a class="btn btn-primary" href="{{ config('sewajas.google_maps_review') }}" target="_blank" rel="noopener">Buka Ulasan Google Maps</a>
            </div>
        </div>
    </div>
</section>

<section class="section section-cream" id="best-seller">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Paling banyak disewa</span>
                <h2>Best Seller</h2>
                <p class="section-sub">Tiga jas favorit pelanggan Sewa Jas Tanjungpinang: hitam, cream, dan navy.</p>
            </div>
            <a class="text-link" href="{{ route('katalog', ['urut' => 'populer']) }}">Semua best seller &rarr;</a>
        </div>

        @if($populer->count())
            <div class="product-grid">
                @foreach($populer as $jas)
                    @include('partials.jas-card', ['jas' => $jas])
                @endforeach
            </div>
        @else
            <div class="empty-state">
                <strong>Belum ada jas yang tersedia.</strong>
                <p>Silakan cek kembali dalam waktu dekat.</p>
            </div>
        @endif
    </div>
</section>

<section class="section" id="momen">
    <div class="container">
        <div class="section-head center">
            <div>
                <span class="eyebrow">Untuk setiap acara</span>
                <h2>Sewa Jas untuk Momen Spesial Kamu</h2>
                <p class="section-sub">Tersedia ukuran lengkap S sampai XXXL. Bersih, wangi, dan langsung siap pakai.</p>
            </div>
        </div>

        <div class="moment-grid">
            <article class="moment-card">
                <div class="moment-media">
                    <img src="{{ asset('img/momen-wisuda.jpg') }}" alt="Jas untuk wisuda" loading="lazy">
                </div>
                <div class="moment-body">
                    <span class="moment-number">01</span>
                    <h3>Wisuda</h3>
                    <p>Tampil rapi di hari kelulusan bersama keluarga dan teman.</p>
                </div>
            </article>

            <article class="moment-card">
                <div class="moment-media">
                    <img src="{{ asset('img/momen-groomsman.jpg') }}" alt="Jas untuk groomsman" loading="lazy">
                </div>
                <div class="moment-body">
                    <span class="moment-number">02</span>
                    <h3>Groomsman</h3>
                    <p>Jas formal untuk tampil kompak dan rapi sebagai pendamping pengantin pria di akad dan resepsi.</p>
                </div>
            </article>

            <article class="moment-card">
                <div class="moment-media">
                    <img src="{{ asset('img/momen-event-besar.jpg') }}" alt="Jas untuk event besar" loading="lazy">
                </div>
                <div class="moment-body">
                    <span class="moment-number">03</span>
                    <h3>Event Besar</h3>
                    <p>Seminar, konferensi, dan acara resmi yang butuh penampilan profesional.</p>
                </div>
            </article>

            <article class="moment-card">
                <div class="moment-media">
                    <img src="{{ asset('img/momen-promnight.jpg') }}" alt="Jas untuk promnight" loading="lazy">
                </div>
                <div class="moment-body">
                    <span class="moment-number">04</span>
                    <h3>Promnight</h3>
                    <p>Gaya formal yang tetap modis untuk malam prom dan pesta sekolah.</p>
                </div>
            </article>

            <article class="moment-card">
                <div class="moment-media">
                    <img src="{{ asset('img/momen-photoshoot.jpg') }}" alt="Jas untuk photoshoot" loading="lazy">
                </div>
                <div class="moment-body">
                    <span class="moment-number">05</span>
                    <h3>Photoshoot</h3>
                    <p>Tampil anggun, profesional, dan berkesan di setiap momen penting dengan koleksi jas terbaik kami.</p>
                </div>
            </article>
        </div>

        <div class="moment-cta">
            <a class="btn btn-primary" href="{{ route('katalog') }}">Pilih Jas untuk Momenmu</a>
        </div>
    </div>
</section>

<section class="section" id="faq">
    <div class="container faq-grid">
        <div>
            <span class="eyebrow">Pertanyaan umum</span>
            <h2>Butuh bantuan sebelum menyewa?</h2>
            <p class="muted">Berikut beberapa pertanyaan yang paling sering ditanyakan pelanggan.</p>
            <a class="btn btn-primary btn-wa" href="https://wa.me/{{ config('sewajas.whatsapp') }}?text={{ rawurlencode(config('sewajas.whatsapp_text')) }}" target="_blank" rel="noopener">@include('partials.whatsapp-icon') Chat WhatsApp</a>
        </div>
        <div class="faq-list">
            <details open>
                <summary>Apakah bisa sewa hanya satu hari?</summary>
                <p>Bisa. Minimal sewa adalah satu hari dan dihitung per tanggal mulai sampai tanggal selesai.</p>
            </details>
            <details>
                <summary>Bagaimana cara membayar?</summary>
                <p>MinJas menerima QRIS dan cash di toko. Untuk QRIS, unggah bukti pembayaran melalui halaman pesanan.</p>
            </details>
            <details>
                <summary>Apakah jas sudah bersih?</summary>
                <p>Ya. Setiap jas dicuci dan disetrika setelah dikembalikan, lalu diperiksa kembali sebelum diserahkan ke pelanggan berikutnya.</p>
            </details>
            <details>
                <summary>Apakah bisa booking untuk acara besok?</summary>
                <p>MinJas sarankan segera fitting H-7 hari sebelum acara agar pilihan masih lengkap.</p>
            </details>
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-inner">
        <div>
            <span class="eyebrow eyebrow-light">Siap tampil memukau?</span>
            <h2>Jas terbaikmu sudah menunggu.</h2>
            <p>Pilih koleksi favoritmu sekarang dan selesaikan pemesanan dalam hitungan menit.</p>
        </div>
        <a class="btn btn-light" href="{{ route('katalog') }}">Mulai Sewa</a>
    </div>
</section>

@endsection