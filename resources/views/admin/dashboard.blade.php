@extends('layouts.admin')

@section('judul', 'Dashboard')
@section('subjudul', 'Ringkasan operasional Sewa Jas Tanjungpinang.')

@section('isi')
@php
    $rupiah = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
@endphp

<header class="finance-head">
    <div class="finance-head-title">
        <h1>Sewa Jas Tanjungpinang</h1>
        <p>Diperbarui {{ now()->format('d/m/Y H:i') }}</p>
    </div>
    <form class="finance-filter" method="GET" action="{{ route('admin.dashboard') }}">
        <select name="bulan" aria-label="Pilih bulan">
            <option value="{{ now()->subMonth()->format('Y-m') }}" @selected(request('bulan', now()->subMonth()->format('Y-m')) === now()->subMonth()->format('Y-m'))>Bulan lalu</option>
            <option value="{{ now()->format('Y-m') }}" @selected(request('bulan') === now()->format('Y-m'))>Bulan ini</option>
            @foreach($bulanOptions as $nilai => $label)
                <option value="{{ $nilai }}" @selected(request('bulan') === $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        <label>Dari <input type="date" name="dari" value="{{ request('dari', $awal->toDateString()) }}"></label>
        <label>Sampai <input type="date" name="sampai" value="{{ request('sampai', $akhir->toDateString()) }}"></label>
        <button class="btn btn-primary btn-sm" type="submit">Mutakhirkan data</button>
    </form>
</header>

<div class="finance-cards">
    <article class="finance-card">
        <span>Pendapatan</span>
        <strong>{{ $rupiah($pendapatan) }}</strong>
    </article>
    <article class="finance-card">
        <span>Pengeluaran</span>
        <strong>{{ $rupiah($pengeluaran) }}</strong>
    </article>
    <article class="finance-card finance-card-laba">
        <span>Laba</span>
        <strong>{{ $rupiah($pendapatan - $pengeluaran) }}</strong>
    </article>
    <article class="finance-card">
        <span>Belum dikembalikan</span>
        <strong>{{ $belumDikembalikan->count() }} orang</strong>
    </article>
</div>

<div class="finance-grid">
    <section class="finance-panel panel-growth">
        <h2>Pertumbuhan bisnis</h2>
        @php
            $totalAset = $modalAwal + $pemasukan - $pengeluaranAset;
            $skala = max(1, $modalAwal, $pemasukan, $pengeluaranAset, $totalAset);
            $pct = fn ($n) => max(0, min(100, round(((int) $n / $skala) * 100)));
        @endphp
        <div class="finance-rows growth-list">
            <div class="growth-item">
                <span class="growth-label">Modal awal (20 jas)</span>
                <strong class="growth-nilai growth-nilai-plain">{{ $rupiah($modalAwal) }}</strong>
            </div>
            <div class="growth-item">
                <span class="growth-label">Pemasukan</span>
                <div class="growth-track"><div class="growth-bar growth-bar-in" style="width: {{ $pct($pemasukan) }}%"></div><strong class="growth-nilai">{{ $rupiah($pemasukan) }}</strong></div>
            </div>
            <div class="growth-item">
                <span class="growth-label">Pengeluaran inventory &amp; aset</span>
                <div class="growth-track"><div class="growth-bar growth-bar-out" style="width: {{ $pct($pengeluaranAset) }}%"></div><strong class="growth-nilai">{{ $rupiah($pengeluaranAset) }}</strong></div>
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
            @foreach($labelBulanan as $key => $label)
                @php
                    $masuk = (int) ($pendapatanBulanan[$key] ?? 0);
                    $keluar = (int) ($pengeluaranBulanan[$key] ?? 0);
                    $maks = max($masuk, $keluar, 1);
                @endphp
                <div class="finance-chart-col">
                    <div class="finance-chart-bars">
                        <div class="finance-chart-bar finance-chart-bar-in" style="height: {{ max(4, round($masuk / $maks * 100)) }}%" title="Pendapatan {{ $rupiah($masuk) }}"></div>
                        <div class="finance-chart-bar finance-chart-bar-out" style="height: {{ max(4, round($keluar / $maks * 100)) }}%" title="Pengeluaran {{ $rupiah($keluar) }}"></div>
                    </div>
                    <span>{{ $label }}</span>
                </div>
            @endforeach
        </div>
        <div class="finance-legend">
            <span><i class="legend-in"></i> Pendapatan</span>
            <span><i class="legend-out"></i> Pengeluaran</span>
        </div>
    </section>

    <section class="finance-panel">
        <h2>Best seller</h2>
        @forelse($bestSeller as $item)
            <div class="finance-seller">
                <span>{{ $item->nama }}</span>
                <div class="finance-seller-track">
                    <div style="width: {{ max(8, round($item->pesanan_count / max(1, $bestSeller->max('pesanan_count')) * 100)) }}%"></div>
                </div>
                <strong>{{ $item->pesanan_count }}x</strong>
            </div>
        @empty
            <p class="muted">Belum ada pesanan.</p>
        @endforelse
    </section>
</div>

<section class="finance-panel">
    <h2>Belum mengembalikan</h2>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Produk</th>
                    <th>Jatuh tempo</th>
                    <th>Telat</th>
                    <th>Reminder</th>
                </tr>
            </thead>
            <tbody>
                @forelse($belumDikembalikan as $item)
                    <tr>
                        <td><strong>{{ $item->user->name }}</strong></td>
                        <td>{{ $item->jas->nama }}</td>
                        <td>{{ $item->tanggal_selesai->format('d/m/Y') }}</td>
                        <td><strong class="text-danger">{{ $item->telat }} hari</strong></td>
                        <td><a class="btn btn-primary btn-xs" href="{{ $item->wa_url }}" target="_blank" rel="noopener">Kirim WA</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="table-empty">Semua jas sudah dikembalikan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="finance-panel">
    <div class="panel-head">
        <div><h2>Stok produk</h2></div>
        <div class="finance-actions">
            @if(config('sewajas.google_dashboard_url'))
                <a class="btn btn-outline btn-sm" href="{{ config('sewajas.google_dashboard_url') }}" target="_blank" rel="noopener">Buka Dashboard Sheet</a>
            @endif
            <a class="btn btn-outline btn-sm" href="{{ route('admin.ekspor.keuangan', array_filter(request()->only('bulan', 'dari', 'sampai'))) }}">Ekspor Excel</a>
            <form method="POST" action="{{ route('admin.ekspor.google-owner') }}" style="display:inline">
                @csrf
                <input type="hidden" name="bulan" value="{{ request('bulan', now()->subMonth()->format('Y-m')) }}">
                <input type="hidden" name="dari" value="{{ request('dari', $awal->toDateString()) }}">
                <input type="hidden" name="sampai" value="{{ request('sampai', $akhir->toDateString()) }}">
                <button class="btn btn-primary btn-sm" type="submit">Sinkron ke Sheet</button>
            </form>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Stok</th>
                    <th>Sedang disewa</th>
                    <th>Stok tersedia</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stokProduk as $item)
                    <tr>
                        <td><strong>{{ $item['nama'] }}</strong></td>
                        <td>{{ $item['stok'] }}</td>
                        <td>{{ $item['disewa'] }}</td>
                        <td>{{ max(0, $item['stok'] - $item['disewa']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="table-empty">Belum ada stok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
