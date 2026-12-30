@php
    $asyncCartAddEnabled = auth()->check()
        && auth()->user()->role === 'pembeli'
        && request()->routeIs('home', 'pembeli.home', 'pembeli.catalog');
@endphp

<article class="product-card">
    <a class="product-placeholder" href="{{ route('pembeli.products.show', $product) }}" aria-label="Lihat {{ $product->nama_produk }}">
        @if ($product->gambar)
            <img class="product-photo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->gambar) }}" alt="" loading="lazy" decoding="async">
        @else
            <svg viewBox="0 0 64 64" aria-hidden="true">
                <path d="M17 25h30l-3 27H20l-3-27Z" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
                <path d="M23 25c0-6 4-11 9-11s9 5 9 11M24 35h16M27 42h10" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
            <span>WARUNGTRI</span>
        @endif
        @if ($product->stok <= 0)
            <span class="stock-ribbon stock-ribbon-empty">Habis</span>
        @elseif (($product->detail_pesanan_count ?? 0) > 0)
            <span class="stock-ribbon">Pilihan warga</span>
        @endif
    </a>

    <div class="product-card-body">
        <div class="product-meta">
            <span>{{ $product->kategori?->nama_kategori ?? 'Kategori belum tersedia' }}</span>
            <span class="{{ $product->stok > 0 ? 'stock-available' : 'stock-empty' }}">
                {{ $product->stok > 0 ? 'Stok: '.$product->stok : 'Stok habis' }}
            </span>
        </div>
        <a class="product-name" href="{{ route('pembeli.products.show', $product) }}">{{ $product->nama_produk }}</a>
        @if ($product->deskripsi)
            <p class="product-description">{{ \Illuminate\Support\Str::limit($product->deskripsi, 76) }}</p>
        @endif
        <strong class="product-price">Rp {{ number_format((float) $product->harga, 0, ',', '.') }}</strong>

        <div class="product-actions">
            <a class="button button-muted" href="{{ route('pembeli.products.show', $product) }}">Lihat Detail</a>
            <form method="POST" action="{{ route('pembeli.cart.add', $product) }}" @if ($asyncCartAddEnabled) data-async-cart-add @endif>
                @csrf
                <input type="hidden" name="jumlah" value="1">
                <button class="button button-primary" type="submit" name="next_step" value="stay" @disabled($product->stok <= 0)>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Tambah
                </button>
            </form>
        </div>
        @if ($asyncCartAddEnabled)
            <div class="product-cart-feedback" data-cart-feedback role="status" aria-live="polite" hidden></div>
        @endif
    </div>
</article>
