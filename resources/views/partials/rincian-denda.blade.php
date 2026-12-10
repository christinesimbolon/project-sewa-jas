@php
    $sudahKembali = (bool) $pesanan->tanggal_dikembalikan;
    $hariTampil = $sudahKembali ? (int) $pesanan->hari_terlambat : (int) $pesanan->hari_terlambat_aktual;
    $dendaPerHariTampil = $sudahKembali
        ? (int) $pesanan->denda_per_hari
        : (int) round(((int) $pesanan->total_harga) * \App\Models\Pesanan::DENDA_PERSEN / 100);
    $dendaTersimpan = (int) $pesanan->total_denda;
    $estimasi = (! $sudahKembali && $hariTampil > 0) ? $dendaPerHariTampil * $hariTampil : 0;
    $rupiah = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
@endphp

<div class="denda-box">
    <div class="denda-box-head">
        <div>
            <h2>Rincian Denda &amp; Tagihan</h2>
            <p class="muted">Denda dihitung per item: harga sewa item &times; 50% &times; hari terlambat.</p>
        </div>
        <span class="badge badge-{{ $pesanan->badge_pengembalian }}">{{ $pesanan->status_pengembalian }}</span>
    </div>

    <dl class="detail-list denda-list">
        <div><dt>Nama jas</dt><dd>{{ $pesanan->jas->nama }} ({{ $pesanan->ukuran }}, {{ $pesanan->jumlah }} unit)</dd></div>
        <div><dt>Harga sewa item</dt><dd>{{ $rupiah($pesanan->total_harga) }}</dd></div>
        <div><dt>Tanggal jatuh tempo</dt><dd>{{ $pesanan->tanggal_selesai?->format('d M Y') ?? '-' }}</dd></div>
        <div>
            <dt>Tanggal pengembalian</dt>
            <dd>{{ $sudahKembali ? $pesanan->tanggal_dikembalikan->format('d M Y') : 'Belum dikembalikan' }}</dd>
        </div>
        <div>
            <dt>Jumlah hari terlambat</dt>
            <dd>
                @if($hariTampil > 0)
                    <strong class="text-danger">{{ $hariTampil }} hari</strong>
                @else
                    0 hari
                @endif
            </dd>
        </div>
        <div><dt>Denda per hari (50%)</dt><dd>{{ $rupiah($dendaPerHariTampil) }}</dd></div>
        <div>
            <dt>Total denda item</dt>
            <dd>
                @if($sudahKembali)
                    <strong>{{ $rupiah($dendaTersimpan) }}</strong>
                @else
                    <span class="muted">{{ $rupiah(0) }} (belum final)</span>
                @endif
            </dd>
        </div>
        @if($estimasi > 0)
            <div>
                <dt>Estimasi denda hari ini</dt>
                <dd><strong class="text-danger">{{ $rupiah($estimasi) }}</strong></dd>
            </div>
        @endif
        <div><dt>Total harga sewa</dt><dd>{{ $rupiah($pesanan->total_harga) }}</dd></div>
        <div class="denda-total">
            <dt>Total tagihan akhir</dt>
            <dd>{{ $rupiah($pesanan->total_tagihan) }}</dd>
        </div>
    </dl>

    @if($sudahKembali)
        <p class="denda-hint muted">Denda sudah final dan tersimpan. Nilai tidak akan berubah atau terhitung ulang.</p>
    @else
        <p class="denda-hint muted">Denda akan dihitung otomatis dan disimpan saat admin mencatat tanggal pengembalian aktual.</p>
    @endif
</div>
