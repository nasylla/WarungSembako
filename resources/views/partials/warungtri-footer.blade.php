@php
    $footerPickup = config('warungtri.pickup');
    $footerPhoneLink = preg_replace('/[^0-9+]/', '', $footerPickup['phone']);
@endphp

<footer class="site-footer">
    <div class="site-footer-inner">
        <div class="site-footer-main">
            <section class="footer-brand-column">
                <h2>WARUNGTRI</h2>
                <p>Belanja kebutuhan harian dengan mudah dan nyaman. Pesanan disiapkan untuk diambil langsung di WARUNGTRI.</p>
                <span class="footer-trust">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 19 6v5c0 4.5-2.8 7.8-7 10-4.2-2.2-7-5.5-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    Pengambilan langsung di warung
                </span>
            </section>

            <section class="footer-service-column">
                <h2>Layanan Pelanggan</h2>
                <div class="footer-contact-link">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <span><strong>Jam operasional warung:</strong><small>{{ $footerPickup['hours'] }}</small></span>
                </div>
                <a class="footer-contact-link footer-phone" href="tel:{{ $footerPhoneLink }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h4l2 5-3 2a15 15 0 0 0 6 6l2-3 5 2v4c0 1-1 2-2 2C10 20 4 14 3 5c0-1 1-2 2-2Z"/></svg>
                    <span><strong>Telepon:</strong><small>{{ $footerPickup['phone'] }}</small></span>
                </a>
            </section>

            <section class="footer-shopping-column">
                <h2>Jalur Cepat Belanja</h2>
                <ul>
                    <li><a href="{{ route('pembeli.catalog') }}">Katalog produk</a></li>
                    <li><a href="{{ route('home') }}#cara-pemesanan">Cara pemesanan</a></li>
                    <li><a href="{{ route('login') }}">Masuk sebagai pembeli</a></li>
                </ul>
            </section>
        </div>

        <div class="site-footer-bottom{{ request()->routeIs('home', 'pembeli.home', 'pembeli.catalog') ? ' is-centered' : '' }}">
            <span>&copy; {{ date('Y') }} WARUNGTRI. Informasi lokasi dan layanan resmi WARUNGTRI.</span>
            @unless (request()->routeIs('home', 'pembeli.home', 'pembeli.catalog'))
                <a href="{{ $footerPickup['map_url'] }}" target="_blank" rel="noopener noreferrer">Lihat lokasi WARUNGTRI di Google Maps <span aria-hidden="true">&rarr;</span></a>
            @endunless
        </div>
    </div>
</footer>
