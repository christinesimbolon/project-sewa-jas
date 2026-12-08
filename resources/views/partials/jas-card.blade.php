@props(['jas'])

@php($tanpaStok = $jas->tanpaStok())
@php($fotoUtuh = $jas->fotoUtuh())

<article class="product-card">
    <a class="product-media {{ $fotoUtuh ? 'product-media-full' : '' }}" href="{{ route('jas.detail', $jas) }}" aria-label="Lihat detail {{ $jas->nama }}">
        @if($jas->gambar_url)
            <img src="{{ $jas->gambar_url }}" alt="{{ $jas->nama }}" loading="lazy">
        @else
            <span class="product-placeholder" aria-hidden="true">
                <span>PW</span>
                <small>Foto jas</small>
            </span>
        @endif
        <span class="product-category">{{ $jas->kategori->nama ?? 'Jas' }}</span>
        @unless($tanpaStok)
            @if($jas->stok < 1)
                <span class="product-soldout">Stok habis</span>
            @endif
        @endunless
    </a>

    <div class="product-body">
        <div class="product-meta">
            <span class="rating">
                <span aria-hidden="true">&#9733;</span>
                {{ number_format($jas->rata_rating, 1, ',', '.') }}
            </span>
            @unless($tanpaStok)
                <span class="stock {{ $jas->stok < 1 ? 'stock-empty' : ($jas->stok <= 2 ? 'stock-low' : '') }}">
                    Stok {{ $jas->stok }}
                </span>
            @endunless
        </div>
        <h3><a href="{{ route('jas.detail', $jas) }}">{{ $jas->nama }}</a></h3>
        <p class="product-price">
            Rp {{ number_format($jas->harga_sewa, 0, ',', '.') }}
            <span>/ 24 Jam</span>
        </p>
        <a class="btn btn-outline btn-sm btn-block" href="{{ route('jas.detail', $jas) }}">Lihat Detail</a>
    </div>
</article>
