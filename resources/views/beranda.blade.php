@extends('layouts.app')

@section('title', 'Sewa Jas Tanjungpinang — Jas Best Seller, Vest & Dasi')

@section('body_class', 'page-beranda')

@section('isi')
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow">Rental Jas Premium Tanjungpinang</span>
            <h1>Tampil <em>Elegan</em> di Setiap Momen Spesial</h1>
            <p>Sewa jas best seller warna hitam, cream, dan navy tanpa ribet. Lengkapi juga penampilanmu dengan vest dan dasi. Semua koleksi bersih, wangi, disetrika rapi, dan siap pakai saat kamu ambil.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="{{ route('katalog') }}">Lihat Katalog</a>
                <a class="btn btn-outline" href="#best-seller">Jas Terpopuler</a>
            </div>
            <div class="hero-stats">
                <div><strong>500+</strong><span>Pelanggan puas</span></div>
                <div><strong>3</strong><span>Warna jas best seller</span></div>
                <div><strong>4.8/5</strong><span>Rating pelanggan</span></div>
            </div>
        </div>

        <div class="hero-visual">
            <div class="hero-frame hero-photo">
                <img src="{{ asset('img/hero-sewa-jas.jpg') }}" alt="Dua model memakai jas Sewa Jas Tanjungpinang">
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
            <div><strong>Higienis</strong><p>Dicuci dan disetrika sebelum diserahkan.</p></div>
        </div>
        <div class="feature-item">
            <span class="feature-icon">&#9201;</span>
            <div><strong>Fleksibel</strong><p>Sewa harian, ambil langsung di toko.</p></div>
        </div>
        <div class="feature-item">
            <span class="feature-icon">&#9733;</span>
            <div><strong>Ukuran lengkap</strong><p>Tersedia ukuran S sampai XXL.</p></div>
        </div>
        <div class="feature-item">
            <span class="feature-icon">&#128179;</span>
            <div><strong>Bayar mudah</strong><p>QRIS atau cash di toko.</p></div>
        </div>
    </div>
</section>

<section class="section" id="kategori">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Kategori unggulan</span>
                <h2>Temukan jas sesuai acaramu</h2>
            </div>
            <a class="text-link" href="{{ route('katalog') }}">Lihat semua koleksi &rarr;</a>
        </div>

        <div class="category-grid">
            @forelse($kategori as $item)
                <a class="category-card" href="{{ route('katalog', ['kategori' => $item->slug]) }}">
                    <span class="category-icon" aria-hidden="true">{{ strtoupper(substr($item->nama, 0, 1)) }}</span>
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
                <p class="section-sub">Tersedia ukuran lengkap S sampai XXL. Bersih, wangi, dan langsung siap pakai.</p>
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
                    <img src="{{ asset('img/momen-pernikahan.jpg') }}" alt="Jas untuk pernikahan" loading="lazy">
                </div>
                <div class="moment-body">
                    <span class="moment-number">02</span>
                    <h3>Pernikahan</h3>
                    <p>Jas formal untuk menghadiri akad, resepsi, atau menjadi pendamping.</p>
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
                    <p>Lengkapi sesi foto profil, prewedding, atau konten dengan jas terbaik.</p>
                </div>
            </article>
        </div>

        <div class="moment-cta">
            <a class="btn btn-primary" href="{{ route('katalog') }}">Pilih Jas untuk Momenmu</a>
        </div>
    </div>
</section>

<section class="section section-cream" id="vest-dasi">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Pelengkap penampilan</span>
                <h2>Vest &amp; Dasi</h2>
                <p class="section-sub">Bukan cuma jas — vest dan dasi juga bisa kamu sewa satuan untuk melengkapi gaya.</p>
            </div>
            <a class="text-link" href="{{ route('katalog', ['kategori' => 'vest']) }}">Lihat koleksi vest &rarr;</a>
        </div>

        <div class="accessory-grid">
            <article class="accessory-card">
                <div class="accessory-media">
                    <img src="{{ asset('img/jas/vest-hitam.jpg') }}" alt="Vest formal hitam" loading="lazy">
                </div>
                <div class="accessory-body">
                    <span class="badge badge-info">Vest</span>
                    <h3>Vest Formal</h3>
                    <p>Vest dengan potongan rapi untuk melengkapi kemeja atau jas. Tersedia warna hitam, abu, krem, dan cokelat.</p>
                    <p class="accessory-price">Rp 30.000 <span>/ hari</span></p>
                    <a class="btn btn-outline btn-sm" href="{{ route('katalog', ['kategori' => 'vest']) }}">Sewa Vest</a>
                </div>
            </article>

            <article class="accessory-card">
                <div class="accessory-media">
                    <img src="{{ asset('img/jas/dasi-bermotif.jpg') }}" alt="Koleksi dasi polos dan bermotif" loading="lazy">
                </div>
                <div class="accessory-body">
                    <span class="badge badge-info">Dasi</span>
                    <h3>Dasi Polos &amp; Bermotif</h3>
                    <p>Pilih dasi polos untuk tampilan bersih atau dasi bermotif untuk aksen yang lebih berani.</p>
                    <p class="accessory-price">Rp 10.000 <span>polos &middot; Rp 12.000 bermotif</span></p>
                    <a class="btn btn-outline btn-sm" href="{{ route('katalog', ['kategori' => 'dasi']) }}">Sewa Dasi</a>
                </div>
            </article>
        </div>

        <div class="accessory-gallery">
            <figure>
                <img src="{{ asset('img/jas/vest-abu.jpg') }}" alt="Vest abu-abu" loading="lazy">
                <figcaption>Vest Abu</figcaption>
            </figure>
            <figure>
                <img src="{{ asset('img/jas/vest-krem.jpg') }}" alt="Vest krem" loading="lazy">
                <figcaption>Vest Krem</figcaption>
            </figure>
            <figure>
                <img src="{{ asset('img/jas/vest-cokelat.jpg') }}" alt="Vest cokelat" loading="lazy">
                <figcaption>Vest Cokelat</figcaption>
            </figure>
            <figure>
                <img src="{{ asset('img/jas/dasi-polos.jpg') }}" alt="Dasi polos" loading="lazy">
                <figcaption>Dasi Polos</figcaption>
            </figure>
        </div>
    </div>
</section>

<section class="section section-cream" id="testimoni">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Kata pelanggan</span>
                <h2>Testimoni</h2>
                <p class="section-sub">Pengalaman nyata pelanggan yang sudah menyewa di Sewa Jas Tanjungpinang.</p>
            </div>
            @auth
                @if(auth()->user()->isCustomer())
                    <a class="text-link" href="{{ route('pesanan.index') }}">Pesanan saya &rarr;</a>
                @endif
            @endauth
        </div>

        @include('layouts.pesan')

        <form class="form testimoni-form" method="POST" action="{{ route('testimoni.publik') }}">
            @csrf
            <input class="honeypot" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">

            <div class="testimoni-form-head">
                <span class="eyebrow">Bagikan pengalamanmu</span>
                <h3>Tulis Testimoni</h3>
                <p class="muted">Sudah pernah menyewa? Tulis testimoni di sini — langsung tampil di halaman ini.</p>
            </div>

            <div class="testimoni-form-grid">
                <div class="field">
                    <label for="testimoni-nama">Nama <span class="required">*</span></label>
                    <input id="testimoni-nama" name="nama" value="{{ old('nama') }}" maxlength="60" placeholder="Nama kamu" required>
                </div>

                <div class="field">
                    <label for="testimoni-jas">Jas yang disewa</label>
                    <select id="testimoni-jas" name="jas">
                        <option value="">&mdash; Pilih jas (opsional) &mdash;</option>
                        @foreach($daftarJas as $namaJas)
                            <option value="{{ $namaJas }}" @selected(old('jas') === $namaJas)>{{ $namaJas }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="testimoni-rating">Rating <span class="required">*</span></label>
                    <select id="testimoni-rating" name="rating" required>
                        @for($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}" @selected((int) old('rating', 5) === $i)>{{ $i }} bintang</option>
                        @endfor
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="testimoni-komentar">Testimoni <span class="required">*</span></label>
                <textarea id="testimoni-komentar" name="komentar" rows="4" maxlength="600" placeholder="Ceritakan pengalamanmu menyewa di Sewa Jas Tanjungpinang..." required>{{ old('komentar') }}</textarea>
            </div>

            <button class="btn btn-primary" type="submit">Kirim Testimoni</button>
        </form>

        <div class="testimonial-grid">
            @forelse($testimoni as $item)
                @php($rating = (int) ($item['rating'] ?? 5))
                <article class="testimonial-card">
                    <div class="stars" aria-label="Rating {{ $rating }} dari 5">
                        @for($i = 1; $i <= 5; $i++)
                            <span class="{{ $i <= $rating ? 'filled' : '' }}">&#9733;</span>
                        @endfor
                    </div>
                    <p>&ldquo;{{ $item['komentar'] }}&rdquo;</p>
                    <footer>
                        <span class="avatar">{{ strtoupper(substr($item['nama'], 0, 1)) }}</span>
                        <div>
                            <strong>{{ $item['nama'] }}</strong>
                            <small>
                                {{ $item['jas'] ?? 'Sewa Jas Tanjungpinang' }} &middot;
                                {{ $item['tanggal'] ? $item['tanggal']->format('d/m/Y') : 'Baru saja' }}
                            </small>
                        </div>
                    </footer>
                </article>
            @empty
                <div class="empty-state">
                    <strong>Belum ada testimoni.</strong>
                    <p>Testimoni dapat ditulis setelah pesananmu selesai.</p>
                </div>
            @endforelse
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
                <summary>Apakah vest dan dasi bisa disewa tanpa jas?</summary>
                <p>Bisa. Vest dan dasi tersedia sebagai item satuan di katalog, jadi kamu bisa menyewanya tanpa mengambil jas.</p>
            </details>
            <details>
                <summary>Bagaimana cara membayar?</summary>
                <p>Kami menerima QRIS dan cash di toko. Untuk QRIS, unggah bukti pembayaran melalui halaman pesanan.</p>
            </details>
            <details>
                <summary>Apakah jas sudah bersih?</summary>
                <p>Ya. Setiap jas dicuci dan disetrika setelah dikembalikan, lalu diperiksa kembali sebelum diserahkan ke pelanggan berikutnya.</p>
            </details>
            <details>
                <summary>Apakah bisa memesan untuk acara besok?</summary>
                <p>Bisa, selama stok tersedia. Kami menyarankan memesan minimal 1–2 hari sebelum acara agar ukuran pilihan masih lengkap.</p>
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
