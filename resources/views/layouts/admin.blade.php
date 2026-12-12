@php
    $menungguVerifikasi = \App\Models\Pembayaran::where('status', \App\Enums\StatusPembayaran::Pending)->count();
    $menu = [
        ['route' => 'admin.dashboard', 'aktif' => 'admin.dashboard', 'label' => 'Dashboard', 'ikon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
        ['route' => 'admin.jas.index', 'aktif' => 'admin.jas.*', 'label' => 'Kelola Jas', 'ikon' => 'M8 4l4 3 4-3 4 5-3 2v9H7v-9L4 9z'],
        ['route' => 'admin.kategori.index', 'aktif' => 'admin.kategori.*', 'label' => 'Kategori', 'ikon' => 'M4 5h7v7H4zM13 5h7v7h-7zM4 14h7v7H4zM13 14h7v7h-7z'],
        ['route' => 'admin.verifikasi.index', 'aktif' => 'admin.verifikasi.*', 'label' => 'Verifikasi Pembayaran', 'ikon' => 'M4 5h16v14H4zM8 12l3 3 5-6', 'badge' => $menungguVerifikasi],
        ['route' => 'admin.pesanan.index', 'aktif' => 'admin.pesanan.*', 'label' => 'Kelola Pesanan', 'ikon' => 'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6'],
        ['route' => 'admin.pengguna.index', 'aktif' => 'admin.pengguna.*', 'label' => 'Data Pengguna', 'ikon' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0'],
        ['route' => 'admin.testimoni.index', 'aktif' => 'admin.testimoni.*', 'label' => 'Testimoni', 'ikon' => 'M4 5h16v11H8l-4 4zM8 9h8M8 12h5'],
        ['route' => 'admin.promo.index', 'aktif' => 'admin.promo.*', 'label' => 'Promo', 'ikon' => 'M3 12V4h8l9 9-8 8zM7.5 8.5h.01'],
        ['route' => 'admin.pengeluaran.index', 'aktif' => 'admin.pengeluaran.*', 'label' => 'Pengeluaran', 'ikon' => 'M12 3v18m6-15H9a3 3 0 000 6h6a3 3 0 010 6H5'],
        ['route' => 'admin.laporan', 'aktif' => 'admin.laporan', 'label' => 'Laporan', 'ikon' => 'M5 3h14v18H5zM9 8h6M9 12h6M9 16h4'],
        ['route' => 'admin.ekspor.index', 'aktif' => 'admin.ekspor.*', 'label' => 'Ekspor Harian', 'ikon' => 'M12 3v12m0 0l-4-4m4 4l4-4M5 21h14'],
        ['route' => 'admin.pin.verify', 'aktif' => 'admin.pin.*', 'label' => 'Keamanan PIN', 'ikon' => 'M12 3l7 3v6c0 4.4-3 7.4-7 9-4-1.6-7-4.6-7-9V6zM9 12l2 2 4-4'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Admin') — Sewajas.tanjungpinang</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
    @stack('head')
</head>
<body class="admin-body @yield('body_class')">
<a class="skip-link" href="#konten-admin">Lewati ke konten</a>

<div class="admin-shell">
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="admin-brand">
            <a class="brand brand-light" href="{{ route('admin.dashboard') }}">
                <img class="brand-logo" src="{{ asset('img/logo-sewa-jas.png') }}?v={{ filemtime(public_path('img/logo-sewa-jas.png')) }}" alt="Logo Sewajas Tanjungpinang">
            </a>
            <button class="sidebar-close" type="button" aria-label="Tutup menu" id="sidebarClose">&times;</button>
        </div>

        <nav class="admin-nav" aria-label="Navigasi admin">
            @foreach($menu as $item)
                <a href="{{ route($item['route']) }}" class="{{ request()->routeIs($item['aktif']) ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true"><path d="{{ $item['ikon'] }}" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>{{ $item['label'] }}</span>
                    @if(!empty($item['badge']))
                        <span class="nav-badge">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="sidebar-footer">
            <a href="{{ route('beranda') }}" class="btn btn-outline btn-sm btn-block">Lihat Situs</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-ghost btn-sm btn-block" type="submit">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="admin-overlay" id="adminOverlay"></div>

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="sidebar-toggle" type="button" aria-label="Buka menu admin" id="sidebarToggle">
                <span></span><span></span><span></span>
            </button>
            <div class="admin-heading">
                <h1>@yield('judul', 'Dashboard')</h1>
                <p>@yield('subjudul', 'Kelola operasional Sewajas.tanjungpinang dari satu tempat.')</p>
            </div>
            <div class="admin-user">
                <span class="admin-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                <span class="admin-user-text">
                    <strong>{{ auth()->user()->name ?? 'Admin' }}</strong>
                    <small>Administrator</small>
                </span>
            </div>
        </header>

        <main class="admin-content" id="konten-admin">
            @include('layouts.pesan')
            @yield('isi')
        </main>
    </div>
</div>

<script>
    (() => {
        const body = document.body;
        const openBtn = document.getElementById('sidebarToggle');
        const closeBtn = document.getElementById('sidebarClose');
        const overlay = document.getElementById('adminOverlay');

        const setOpen = (open) => body.classList.toggle('sidebar-open', open);
        const layarBesar = () => window.matchMedia('(min-width: 961px)').matches;
        const tutupSidebar = () => {
            if (layarBesar()) body.classList.remove('sidebar-closed');
            else setOpen(false);
        };

        openBtn?.addEventListener('click', () => {
            if (layarBesar()) body.classList.toggle('sidebar-closed');
            else setOpen(!body.classList.contains('sidebar-open'));
        });
        closeBtn?.addEventListener('click', tutupSidebar);
        overlay?.addEventListener('click', tutupSidebar);

        document.querySelectorAll('.admin-nav a').forEach((link) => {
            link.addEventListener('click', tutupSidebar);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') tutupSidebar();
        });
    })();
</script>
@stack('scripts')
</body>
</html>