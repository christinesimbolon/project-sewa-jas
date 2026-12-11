@extends('layouts.admin')

@section('body_class', 'sheet-page')
@section('judul', 'Laporan')
@section('subjudul', 'Laporan operasional Sewa Jas Tanjungpinang.')

@section('isi')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $wa = function ($hp, $nama, $produk, $jatuhTempo, $telat) {
        $nomor = preg_replace('/\D+/', '', (string) $hp) ?: '';
        if (str_starts_with($nomor, '0')) { $nomor = '62'.substr($nomor, 1); }
        elseif (str_starts_with($nomor, '8')) { $nomor = '62'.$nomor; }
        $pesan = \App\Support\PesanWhatsApp::pengembalian(
            (string) $nama,
            (string) $produk,
            (string) ($jatuhTempo ?: '-'),
            (int) $telat,
        );
        return 'https://wa.me/'.$nomor.'?text='.rawurlencode($pesan);
    };
    $maks = max(1, (int) $chart->max(fn ($c) => max($c['pendapatan'], $c['pengeluaran'])));
@endphp

@if($error)
    <div class="alert alert-warning"><strong>Gagal memuat spreadsheet:</strong> {{ $error }}</div>
@endif

@if($terlambat->isNotEmpty())
    <div class="alert alert-warning">
        <strong>Perhatian:</strong> {{ $terlambat->count() }} customer terlambat mengembalikan jas.
        <a href="#belum-mengembalikan">Lihat daftar keterlambatan &rarr;</a>
    </div>
@endif

<header class="finance-head">
    <div class="finance-head-title">
        <h1>Sewa Jas Tanjungpinang</h1>
        <p>Diperbarui {{ now()->format('d/m/Y H:i') }}</p>
    </div>
    <form class="finance-filter" method="GET" action="{{ route('admin.laporan') }}">
        <span class="badge badge-info">Bulan lalu</span>
        <label>Dari <input type="date" name="dari" value="{{ $awal->toDateString() }}"></label>
        <label>Sampai <input type="date" name="sampai" value="{{ $akhir->toDateString() }}"></label>
        <button class="btn btn-primary btn-sm" type="submit">Mutakhirkan data</button>
    </form>
</header>

<div class="finance-cards">
    <article class="finance-card"><span>Pendapatan</span><strong>{{ $rupiah($pendapatan) }}</strong></article>
    <article class="finance-card"><span>Pengeluaran</span><strong>{{ $rupiah($pengeluaran) }}</strong></article>
    <article class="finance-card {{ $laba < 0 ? 'finance-card-laba' : '' }}"><span>Laba</span><strong>{{ $rupiah($laba) }}</strong></article>
    <article class="finance-card">
        <span>Belum dikembalikan</span>
        <strong>{{ $belum->count() }} orang</strong>
        @if($terlambat->isNotEmpty())
            <small class="text-danger">{{ $terlambat->count() }} di antaranya terlambat</small>
        @endif
    </article>
</div>

<div class="finance-grid">
    <section class="finance-panel panel-growth">
        <h2>Pertumbuhan bisnis</h2>
        @php
            $totalAset = $modal + $pemasukan - $pengeluaranSemua;
            $skala = max(1, $modal, $pemasukan, $pengeluaranSemua, $totalAset);
            $pct = fn ($n) => max(0, min(100, round(((int) $n / $skala) * 100)));
        @endphp
        <div class="finance-rows growth-list">
            <div class="growth-item">
                <span class="growth-label">Modal awal (20 jas)</span>
                <strong class="growth-nilai growth-nilai-plain">{{ $rupiah($modal) }}</strong>
            </div>
            <div class="growth-item">
                <span class="growth-label">Pemasukan</span>
                <div class="growth-track"><div class="growth-bar growth-bar-in" style="width: {{ $pct($pemasukan) }}%"></div><strong class="growth-nilai">{{ $rupiah($pemasukan) }}</strong></div>
            </div>
            <div class="growth-item">
                <span class="growth-label">Pengeluaran inventory &amp; aset</span>
                <div class="growth-track"><div class="growth-bar growth-bar-out" style="width: {{ $pct($pengeluaranSemua) }}%"></div><strong class="growth-nilai">{{ $rupiah($pengeluaranSemua) }}</strong></div>
            </div>
            <div class="growth-item">
                <span class="growth-label">Total aset ini</span>
                <div class="growth-track growth-track-total"><div class="growth-bar growth-bar-total" style="width: {{ $pct($totalAset) }}%"></div><strong class="growth-nilai">{{ $rupiah($totalAset) }}</strong></div>
            </div>
        </div>
    </section>

    <section class="finance-panel panel-chart">
        <h2>Pendapatan &amp; pengeluaran (6 bulan terakhir)</h2>
        <div class="finance-chart">
            @foreach($chart as $item)
                <div class="finance-chart-col">
                    <div class="finance-chart-bars">
                        <div class="finance-chart-bar finance-chart-bar-in" style="height: {{ max(4, round($item['pendapatan'] / $maks * 100)) }}%" title="Pendapatan {{ $rupiah($item['pendapatan']) }}"></div>
                        <div class="finance-chart-bar finance-chart-bar-out" style="height: {{ max(4, round($item['pengeluaran'] / $maks * 100)) }}%" title="Pengeluaran {{ $rupiah($item['pengeluaran']) }}"></div>
                    </div>
                    <span>{{ $item['label'] }}</span>
                </div>
            @endforeach
        </div>
        <div class="finance-legend">
            <span><i class="legend-in"></i> Pendapatan</span>
            <span><i class="legend-out"></i> Pengeluaran</span>
        </div>
    </section>

    <section class="finance-panel panel-best">
        <h2>Best seller</h2>
        @forelse($bestSeller as $nama => $jumlah)
            <div class="finance-seller">
                <span>{{ $nama }}</span>
                <div class="finance-seller-track"><div style="width: {{ max(8, round($jumlah / max(1, $bestSeller->max()) * 100)) }}%"></div></div>
                <strong>{{ $jumlah }}x</strong>
            </div>
        @empty
            <p class="muted">Belum ada sewa pada rentang ini.</p>
        @endforelse
    </section>
</div>

<section class="finance-panel" id="belum-mengembalikan">
    <h2>Belum mengembalikan</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Customer</th><th>Produk</th><th>Jatuh tempo</th><th>Telat</th><th>Reminder</th></tr></thead>
            <tbody>
                @forelse($belum->sortByDesc('telat') as $r)
                    <tr>
                        <td><strong>{{ $r['nama'] ?? '-' }}</strong></td>
                        <td>{{ $r['itemsTxt'] ?? '-' }} · {{ $r['ukuran'] ?? '-' }}</td>
                        <td>{{ $r['kembali_fmt'] ?? ($r['kembali'] ?? '-') }}</td>
                        <td>
                            @if(($r['telat'] ?? 0) > 0)
                                <strong class="text-danger">{{ $r['telat'] }} hari</strong>
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td><a class="btn btn-primary btn-xs" target="_blank" rel="noopener" href="{{ $wa($r['hp'] ?? '', $r['nama'] ?? '', $r['itemsTxt'] ?? '', $r['kembali_fmt'] ?? '', $r['telat'] ?? 0) }}">Kirim WA</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="table-empty">Semua jas sudah kembali.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@endsection
