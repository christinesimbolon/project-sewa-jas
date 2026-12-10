@extends('layouts.admin')

@section('body_class', 'sheet-page')
@section('judul', 'Dashboard Sheet')
@section('subjudul', 'Data langsung dari spreadsheet e-form Sewa Jas Tanjungpinang.')

@section('isi')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
@endphp

<header class="finance-head">
    <div class="finance-head-title">
        <h1>Dashboard Spreadsheet</h1>
        <p>Diperbarui {{ now()->format('d/m/Y H:i') }} &middot; Sumber: e-form Sewa Jas</p>
    </div>
    <form class="finance-filter" method="GET" action="{{ route('admin.sheet-dashboard') }}">
        <label>Dari <input type="date" name="dari" value="{{ request('dari', $awal?->toDateString()) }}"></label>
        <label>Sampai <input type="date" name="sampai" value="{{ request('sampai', $akhir?->toDateString()) }}"></label>
        <button class="btn btn-primary btn-sm" type="submit">Mutakhirkan data</button>
        <a class="btn btn-outline btn-sm" href="{{ config('sewajas.eform_url') }}" target="_blank" rel="noopener">Buka E-Form</a>
    </form>
    <form class="finance-filter" method="POST" action="{{ route('admin.sheet-dashboard.sinkron') }}">
        @csrf
        <button class="btn btn-primary btn-sm" type="submit">Sinkron DB → Spreadsheet</button>
    </form>
</header>

@if($error)
    <div class="alert alert-warning">
        <strong>Gagal membaca spreadsheet:</strong> {{ $error }}
    </div>
@endif

@if($terlambat->isNotEmpty())
    <div class="alert alert-warning">
        <strong>Perhatian:</strong> {{ $terlambat->count() }} customer terlambat mengembalikan jas.
        <a href="#belum-mengembalikan">Lihat daftar keterlambatan &rarr;</a>
    </div>
@endif

<div class="finance-cards">
    <article class="finance-card">
        <span>Pendapatan (periode ini)</span>
        <strong>{{ $rupiah($pendapatan) }}</strong>
    </article>
    <article class="finance-card">
        <span>Total transaksi</span>
        <strong>{{ $difilter->count() }}</strong>
    </article>
    <article class="finance-card">
        <span>Belum dikembalikan</span>
        <strong>{{ $belum->count() }} orang</strong>
        @if($terlambat->isNotEmpty())
            <small class="text-danger">{{ $terlambat->count() }} di antaranya terlambat</small>
        @endif
    </article>
    <article class="finance-card finance-card-laba">
        <span>Item terlaris</span>
        <strong>{{ $bestSeller->count() }} jenis</strong>
    </article>
</div>

<div class="finance-grid">
    <section class="finance-panel panel-best">
        <h2>Best seller</h2>
        @forelse($bestSeller as $nama => $jumlah)
            <div class="finance-seller">
                <span>{{ $nama }}</span>
                <div class="finance-seller-track">
                    <div style="width: {{ max(8, round($jumlah / max(1, $bestSeller->max()) * 100)) }}%"></div>
                </div>
                <strong>{{ $jumlah }}x</strong>
            </div>
        @empty
            <p class="muted">Belum ada transaksi pada rentang ini.</p>
        @endforelse
    </section>

    <section class="finance-panel panel-harga">
        <h2>Harga sewa <small>otomatis dari database website</small></h2>
        <div class="finance-rows finance-scroll">
            @forelse($harga as $item)
                <div class="finance-row">
                    <span>{{ $item->nama }}</span>
                    <strong>{{ $rupiah($item->harga_sewa) }} / hari</strong>
                </div>
            @empty
                <p class="muted">Belum ada produk.</p>
            @endforelse
        </div>
    </section>
</div>

<section class="finance-panel" id="belum-mengembalikan">
    <h2>Belum mengembalikan</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Produk</th>
                    <th>Ambil</th>
                    <th>Jatuh tempo</th>
                    <th>Telat</th>
                    <th>Total</th>
                    <th>Reminder</th>
                </tr>
            </thead>
            <tbody>
                @forelse($belum->sortByDesc('telat') as $r)
                    <tr>
                        <td><strong>{{ $r['nama'] ?? '-' }}</strong></td>
                        <td>{{ $r['itemsTxt'] ?? '-' }} · {{ $r['ukuran'] ?? '-' }}</td>
                        <td>{{ $r['ambil_fmt'] ?? '-' }}</td>
                        <td>{{ $r['kembali_fmt'] ?? '-' }} · jam {{ $r['jam_fmt'] ?? '-' }}</td>
                        <td>
                            @if(($r['telat'] ?? 0) > 0)
                                <strong class="text-danger">{{ $r['telat'] }} hari</strong>
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td>{{ $rupiah($r['total'] ?? 0) }}</td>
                        <td>
                            <a class="btn btn-primary btn-xs" target="_blank" rel="noopener"
                               href="{{ $waUrl($r['hp'] ?? '', $r['nama'] ?? '', $r['itemsTxt'] ?? '') }}">Kirim WA</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="table-empty">Semua jas sudah kembali.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="finance-panel">
    <h2>Semua transaksi di spreadsheet</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Ambil</th>
                    <th>Kembali</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($difilter->sortByDesc('dibuat') as $r)
                    <tr>
                        <td>{{ $r['id'] ?? '-' }}</td>
                        <td>{{ $r['nama'] ?? '-' }}</td>
                        <td>{{ $r['itemsTxt'] ?? '-' }}</td>
                        <td>{{ $r['ambil_fmt'] ?? '-' }}</td>
                        <td>{{ $r['kembali_fmt'] ?? '-' }}</td>
                        <td>{{ $rupiah($r['total'] ?? 0) }}</td>
                        <td>{{ ucfirst($r['status'] ?? '-') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="table-empty">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@push('scripts')
<script>
    (() => {
        const samakan = () => {
            const panel = document.querySelector('.panel-harga');
            const best = document.querySelector('.panel-best');
            const scroll = document.querySelector('.panel-harga .finance-scroll');
            if (!panel || !best || !scroll) return;
            const judul = panel.querySelector('h2')?.offsetHeight || 0;
            scroll.style.maxHeight = Math.max(60, best.getBoundingClientRect().height - judul - 56) + 'px';
        };
        samakan();
        window.addEventListener('resize', samakan);
    })();
</script>
@endpush
@endsection
