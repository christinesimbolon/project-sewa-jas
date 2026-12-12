@extends('layouts.app')

@section('title', 'Keranjang — Sewajas.tanjungpinang')
@section('body_class', 'halaman-keranjang')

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
        <p>Pilih barang yang ingin disewa, lalu checkout hanya untuk barang yang dipilih.</p>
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
                    <div class="cart-select-bar">
                        <label class="cart-check cart-check-all" for="pilih-semua">
                            <input type="checkbox" id="pilih-semua" @checked($jumlahTerpilih > 0 && $jumlahTerpilih === $items->count())>
                            <span>Pilih Semua</span>
                        </label>
                        <span class="cart-select-hint"><strong data-selected-count>{{ $jumlahTerpilih }}</strong> dari {{ $items->count() }} barang dipilih</span>
                    </div>

                    @foreach($items as $item)
                        @php $dipilih = in_array($item->id, $terpilih, true); @endphp
                        <article class="cart-item {{ $dipilih ? 'is-selected' : '' }}"
                                 data-cart-item
                                 data-subtotal="{{ $item->subtotal }}"
                                 data-duration="{{ $item->lama_sewa }}"
                                 data-jumlah="{{ $item->jumlah }}">
                            <label class="cart-check cart-check-item">
                                <input type="checkbox"
                                       name="item_ids[]"
                                       value="{{ $item->id }}"
                                       form="checkout-form"
                                       @checked($dipilih)
                                       aria-label="Pilih {{ $item->jas->nama }}">
                            </label>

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

                                    <form method="POST" action="{{ route('keranjang.destroy', $item) }}" onsubmit="return confirm(@js('Hapus '.$item->jas->nama.' dari keranjang?'))">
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
                        <div>
                            <dt>Jumlah barang dipilih</dt>
                            <dd><span data-selected-count>{{ $jumlahTerpilih }}</span> barang</dd>
                        </div>
                        <div>
                            <dt>Durasi sewa</dt>
                            <dd data-selected-duration>{{ $durasiTeks }}</dd>
                        </div>
                        <div>
                            <dt>Total sewa</dt>
                            <dd data-selected-total>Rp {{ number_format($totalTerpilih, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <p class="summary-note">Hanya barang yang dicentang yang akan masuk ke pesanan. Barang yang tidak dicentang tetap tersimpan di keranjang. Setelah checkout, kamu akan diarahkan ke WhatsApp untuk menanyakan ketersediaan pesanan ke admin. Setelah dikonfirmasi, buka <strong>Pesanan Saya</strong> lalu klik <strong>Bayar Sekarang</strong> untuk memilih QRIS atau Cash di Toko.</p>

                    <form method="POST" action="{{ route('checkout') }}" class="form" id="checkout-form">
                        @csrf
                        <div class="field">
                            <label for="catatan">Catatan untuk admin <span class="optional">(opsional)</span></label>
                            <textarea id="catatan" name="catatan" rows="3" maxlength="500" placeholder="Contoh: ambil jas jam 14.00">{{ old('catatan') }}</textarea>
                        </div>
                        <p class="summary-empty" data-selected-empty @if($jumlahTerpilih > 0) hidden @endif>
                            Centang minimal satu barang di daftar keranjang, atau klik <strong>Pilih Semua</strong> di atas, untuk mengaktifkan tombol checkout.
                        </p>
                        <button class="btn btn-primary btn-block btn-lg" type="submit" data-checkout-button @disabled($jumlahTerpilih === 0)>Checkout &amp; Konfirmasi via WhatsApp</button>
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

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('checkout-form');

        if (!form) {
            return;
        }

        const checkboxes = Array.from(document.querySelectorAll('input[name="item_ids[]"]'));
        const selectAll = document.getElementById('pilih-semua');
        const countTargets = document.querySelectorAll('[data-selected-count]');
        const totalTarget = document.querySelector('[data-selected-total]');
        const durationTarget = document.querySelector('[data-selected-duration]');
        const emptyNote = document.querySelector('[data-selected-empty]');
        const checkoutButton = form.querySelector('[data-checkout-button]');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const selectionUrl = @json(route('keranjang.pilih'));
        const rupiah = (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
        let saveTimer = null;
        let selectionDirty = false;

        const updateSummary = () => {
            const selected = checkboxes.filter((checkbox) => checkbox.checked);
            const selectedItems = selected
                .map((checkbox) => checkbox.closest('[data-cart-item]'))
                .filter(Boolean);
            const total = selectedItems.reduce((sum, item) => sum + Number(item.dataset.subtotal || 0), 0);
            const durations = selectedItems
                .map((item) => Number(item.dataset.duration || 0))
                .filter((value) => value > 0);

            countTargets.forEach((target) => {
                target.textContent = selectedItems.length;
            });

            totalTarget.textContent = rupiah(total);

            if (durations.length === 0) {
                durationTarget.textContent = '—';
            } else {
                const min = Math.min(...durations);
                const max = Math.max(...durations);
                durationTarget.textContent = min === max ? `${min} hari` : `${min}–${max} hari`;
            }

            if (emptyNote) {
                emptyNote.hidden = selectedItems.length > 0;
            }

            checkoutButton.disabled = selectedItems.length === 0;

            checkboxes.forEach((checkbox) => {
                checkbox.closest('[data-cart-item]')?.classList.toggle('is-selected', checkbox.checked);
            });

            if (selectAll) {
                selectAll.checked = selectedItems.length > 0 && selectedItems.length === checkboxes.length;
                selectAll.indeterminate = selectedItems.length > 0 && selectedItems.length < checkboxes.length;
            }
        };

        const selectionPayload = () => {
            const data = new FormData();
            data.append('_token', csrfToken);

            checkboxes
                .filter((checkbox) => checkbox.checked)
                .forEach((checkbox) => data.append('item_ids[]', checkbox.value));

            return data;
        };

        // Simpan pilihan ke session supaya tetap sama setelah halaman dimuat ulang.
        const saveSelection = () => {
            selectionDirty = true;
            clearTimeout(saveTimer);

            saveTimer = setTimeout(() => {
                fetch(selectionUrl, {
                    method: 'POST',
                    body: selectionPayload(),
                    credentials: 'same-origin',
                    keepalive: true,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                }).catch(() => {});
            }, 200);
        };

        // Kirim sisa pilihan saat halaman ditinggalkan, misalnya ketika jumlah
        // barang langsung diubah sebelum jeda penyimpanan selesai.
        window.addEventListener('pagehide', () => {
            if (!selectionDirty) {
                return;
            }

            clearTimeout(saveTimer);

            if (navigator.sendBeacon) {
                navigator.sendBeacon(selectionUrl, selectionPayload());
            }
        });

        checkboxes.forEach((checkbox) => {
            checkbox.addEventListener('change', () => {
                updateSummary();
                saveSelection();
            });
        });

        if (selectAll) {
            selectAll.addEventListener('change', () => {
                checkboxes.forEach((checkbox) => {
                    checkbox.checked = selectAll.checked;
                });

                updateSummary();
                saveSelection();
            });
        }

        updateSummary();
    })();
</script>
@endpush
