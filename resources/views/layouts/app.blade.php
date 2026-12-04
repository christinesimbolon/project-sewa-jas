@php
    $cartCount = auth()->check() && auth()->user()->isCustomer()
        ? auth()->user()->keranjang()->sum('jumlah')
        : 0;
    $waNumber = config('sewajas.whatsapp');
    $waLink = 'https://wa.me/'.$waNumber.'?text='.rawurlencode(config('sewajas.whatsapp_text'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sewa Jas Tanjungpinang — Jas Best Seller, Vest & Dasi')</title>
    <meta name="description" content="Sewa Jas Tanjungpinang menyediakan jas best seller hitam, cream, dan navy, plus vest dan dasi. Koleksi bersih, wangi, dan siap pakai.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
    @stack('head')
</head>
<body class="@yield('body_class')">
<a class="skip-link" href="#konten">Lewati ke konten</a>

<header class="site-header" id="siteHeader">
    <div class="container nav-wrap">
        <a class="brand" href="{{ route('beranda') }}" aria-label="Sewa Jas Tanjungpinang - Beranda">
            <img class="brand-logo" src="{{ asset('img/logo-sewa-jas.png') }}?v={{ filemtime(public_path('img/logo-sewa-jas.png')) }}" alt="Logo Sewa Jas Tanjungpinang">
            <span class="brand-text">
                <strong>Sewa Jas</strong>
                <small>Tanjungpinang</small>
            </span>
        </a>

        <button class="nav-toggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="mainNav" id="navToggle">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="mainNav" aria-label="Navigasi utama">
            <a class="{{ request()->routeIs('beranda') ? 'active' : '' }}" href="{{ route('beranda') }}">Beranda</a>
            <a class="{{ request()->routeIs('katalog', 'jas.detail') ? 'active' : '' }}" href="{{ route('katalog') }}">Katalog</a>
            @auth
                @if(auth()->user()->isCustomer())
                    <a class="{{ request()->routeIs('pesanan.*', 'pembayaran.*') ? 'active' : '' }}" href="{{ route('pesanan.index') }}">Pesanan Saya</a>
                @endif
            @endauth
            <a href="{{ route('beranda') }}#best-seller">Best Seller</a>
            <a href="{{ route('beranda') }}#momen">Momen</a>
            <a href="{{ route('beranda') }}#vest-dasi">Vest &amp; Dasi</a>
            <a href="{{ route('beranda') }}#testimoni">Testimoni</a>
        </nav>

        <div class="nav-actions">
            @auth
                @if(auth()->user()->isAdmin())
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
                @else
                    <a class="cart-link" href="{{ route('keranjang.index') }}" aria-label="Keranjang, {{ $cartCount }} item">
                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 6h15l-1.5 9h-12z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="9" cy="20" r="1.4" fill="currentColor"/><circle cx="18" cy="20" r="1.4" fill="currentColor"/><path d="M6 6L5 3H2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                        <span>Keranjang</span>
                        <span class="cart-badge">{{ $cartCount }}</span>
                    </a>
                    <a class="nav-user" href="{{ route('pesanan.index') }}">{{ auth()->user()->name }}</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="logout-form">
                    @csrf
                    <button class="btn btn-ghost btn-sm" type="submit">Keluar</button>
                </form>
            @else
                <a class="btn btn-ghost btn-sm" href="{{ route('login') }}">Masuk</a>
                <a class="btn btn-primary btn-sm" href="{{ route('login', ['tab' => 'daftar']) }}">Daftar</a>
            @endauth
        </div>
    </div>
</header>

<main id="konten">
    <div class="container flash-wrap">
        @include('layouts.pesan')
    </div>
    @yield('isi')
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand-light" href="{{ route('beranda') }}">
                <img class="brand-logo" src="{{ asset('img/logo-sewa-jas.png') }}?v={{ filemtime(public_path('img/logo-sewa-jas.png')) }}" alt="Logo Sewa Jas Tanjungpinang">
                <span class="brand-text"><strong>Sewa Jas</strong><small>Tanjungpinang</small></span>
            </a>
            <p>Sewa jas online tanpa ribet. Koleksi bersih, wangi, dan disetrika rapi sebelum kamu pakai.</p>
            <div class="footer-social">
                <a href="https://www.instagram.com/sewajas.tanjungpinang?cnvx=MTZwMm1hNGgwamF5bA==" target="_blank" rel="noopener">Instagram</a>
                <a href="https://www.tiktok.com/@sewajas.tanjungpinang" target="_blank" rel="noopener">TikTok</a>
                <a class="wa-inline" href="{{ $waLink }}" target="_blank" rel="noopener">@include('partials.whatsapp-icon') WhatsApp</a>
            </div>
        </div>

        <div>
            <h3>Navigasi</h3>
            <ul class="footer-links">
                <li><a href="{{ route('beranda') }}">Beranda</a></li>
                <li><a href="{{ route('katalog') }}">Katalog Jas</a></li>
                <li><a href="{{ route('beranda') }}#momen">Momen Spesial</a></li>
                <li><a href="{{ route('beranda') }}#vest-dasi">Vest &amp; Dasi</a></li>
                <li><a href="{{ route('beranda') }}#testimoni">Testimoni</a></li>
            </ul>
        </div>

        <div>
            <h3>Bantuan</h3>
            <ul class="footer-links">
                @auth
                    <li><a href="{{ route('pesanan.index') }}">Pesanan Saya</a></li>
                    <li><a href="{{ route('keranjang.index') }}">Keranjang</a></li>
                @else
                    <li><a href="{{ route('login') }}">Masuk / Daftar</a></li>
                @endauth
                <li><a href="{{ route('beranda') }}#kontak">Hubungi Kami</a></li>
                <li><a href="{{ route('beranda') }}#faq">Pertanyaan Umum</a></li>
            </ul>
        </div>

        <div id="kontak">
            <h3>Kontak</h3>
            <ul class="footer-contact">
                <li><span>Alamat</span>Batu IX, Perumahan Rajawali Blok B Nomor 04, Tanjungpinang, Kepulauan Riau.</li>
                <li><span>WhatsApp</span><a class="wa-inline" href="{{ $waLink }}" target="_blank" rel="noopener">@include('partials.whatsapp-icon') 08139786718</a></li>
                <li><span>Jam Buka</span>Senin–Minggu, 09.00–20.00 WIB</li>
                <li><span>Email</span><a href="mailto:sewajas.tanjungpinang@gmail.com">sewajas.tanjungpinang@gmail.com</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <span>&copy; {{ date('Y') }} Sewa Jas Tanjungpinang. Semua hak dilindungi.</span>
            <span>Dibuat untuk memudahkan kamu tampil percaya diri.</span>
        </div>
    </div>
</footer>

<a class="wa-float" href="{{ $waLink }}" target="_blank" rel="noopener" aria-label="Chat WhatsApp Sewajas.tanjungpinang">
    @include('partials.whatsapp-icon')
    <span>Chat WhatsApp</span>
</a>

<script>
    (() => {
        const header = document.getElementById('siteHeader');
        const toggle = document.getElementById('navToggle');
        const nav = document.getElementById('mainNav');

        if (toggle) {
            toggle.addEventListener('click', () => {
                const open = header.classList.toggle('nav-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        document.querySelectorAll('#mainNav a, .nav-actions a').forEach((link) => {
            link.addEventListener('click', () => {
                header.classList.remove('nav-open');
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
            });
        });

        // Mengatur menu aktif berdasarkan bagian halaman.
        const isHomePage = @json(request()->routeIs('beranda'));

        if (isHomePage && nav) {
            const updateActiveNav = () => {
                const currentHash = window.location.hash.substring(1);

                nav.querySelectorAll('a').forEach((link) => {
                    const href = link.getAttribute('href');
                    const linkHash = href.split('#')[1] || '';

                    const isActive = currentHash
                        ? linkHash === currentHash
                        : href === @json(route('beranda'));

                    link.classList.toggle('active', isActive);
                });
            };

            updateActiveNav();
            window.addEventListener('hashchange', updateActiveNav);
        }

        const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    })();
</script>

@stack('scripts')
</body>
</html>