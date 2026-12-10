@extends('layouts.app')

@php
    $activeTab = old('_form_tab', request('tab', 'login'));
    $activeTab = in_array($activeTab, ['login', 'register'], true) ? $activeTab : 'login';
    $pickup = config('warungtri.pickup');
    $currentUser = auth()->user();
    $profileLabel = $currentUser?->role === 'pembeli' ? $currentUser->nama : 'Profil Pembeli';
@endphp

@section('title', $activeTab === 'login' ? 'Masuk Pembeli - WARUNGTRI' : 'Daftar Akun Pembeli - WARUNGTRI')

@section('content')

    <main class="buyer-auth-page" data-buyer-auth data-active-tab="{{ $activeTab }}">
        <div class="buyer-announcement">
            <span aria-hidden="true">▣</span>
            Pesan sembako daring, ambil langsung di Warung Tri. Praktis dan bebas antre!
        </div>

        <header class="buyer-header">
            <a class="buyer-brand" href="{{ route('home') }}" aria-label="WARUNGTRI, beranda">
                <img src="{{ asset('images/logo-warungtri.png') }}" alt="">
                <span>WARUNGTRI<small>SEMBAKO &amp;<br>KEBUTUHAN POKOK</small></span>
            </a>

            <nav class="buyer-navigation" aria-label="Navigasi utama">
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('pembeli.catalog') }}">Katalog Produk</a>
                <a href="{{ route('pembeli.orders.index') }}">Riwayat Pesanan</a>
            </nav>

            <div class="buyer-header-actions">
                <a class="buyer-cart-link" href="{{ route('pembeli.cart') }}" aria-label="Keranjang belanja">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 1.9-1.5L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                </a>
                <div class="buyer-account-link" role="group" aria-label="Profil Pembeli">
                    <span class="buyer-account-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg>
                    </span>
                    <span>{{ $profileLabel }}</span>
                </div>
            </div>
        </header>

        <div class="buyer-auth-content">
            <aside class="buyer-story-panel">
                <section class="buyer-story buyer-story-login">
                    <span class="buyer-story-badge">◉ Akses Pelanggan Setia WARUNGTRI</span>
                    <h1>Belanja Sembako Lebih Hemat Waktu.</h1>
                    <p class="buyer-story-intro">Pesan beras, minyak, telur, dan bumbu dapur dari rumah. Ambil belanjaan segar Anda di warung tanpa perlu antre di kasir.</p>

                    <div class="buyer-benefits">
                        <article>
                            <span class="buyer-benefit-icon" aria-hidden="true">♧</span>
                            <div><h2>Pesanan Siap Tanpa Antre</h2><p>Barang belanjaan sudah disiapkan rapi saat Anda tiba di warung.</p></div>
                        </article>
                        <article>
                            <span class="buyer-benefit-icon" aria-hidden="true">▤</span>
                            <div><h2>Riwayat &amp; Nota Digital Rapi</h2><p>Rekap pengeluaran belanja sembako keluarga tercatat transparan.</p></div>
                        </article>
                        <article>
                            <span class="buyer-benefit-icon" aria-hidden="true">▣</span>
                            <div><h2>Stok Real-Time Terjamin</h2><p>Jaminan ketersediaan kebutuhan pokok dengan kualitas terjaga.</p></div>
                        </article>
                    </div>

                    <div class="buyer-story-spacer" aria-hidden="true"></div>
                    <div class="buyer-pickup-note">
                        <span class="buyer-pickup-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        </span>
                        <div class="buyer-pickup-copy">
                            <strong>TITIK AMBIL MANDIRI</strong>
                            <small>{{ $pickup['address'] }}</small>
                        </div>
                    </div>
                </section>

            </aside>

            <section class="buyer-auth-card" aria-label="Autentikasi pembeli WARUNGTRI">
                <header class="buyer-card-heading">
                    <div class="buyer-card-brand">
                        <span class="buyer-logo-frame"><img src="{{ asset('images/logo-warungtri.png') }}" alt=""></span>
                        <span><strong>WARUNGTRI</strong><small>AREA PEMBELI SEMBAKO</small></span>
                    </div>
                    <p class="buyer-form-switch" data-switch-copy="register" @if ($activeTab !== 'register') hidden @endif>
                        Sudah punya akun?<br>
                        <a href="{{ route('login') }}" data-auth-switch="login">Masuk di sini</a>
                    </p>
                </header>

                @if (session('status'))
                    <div class="buyer-notice buyer-notice-success" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="buyer-notice buyer-notice-error" role="alert">{{ $errors->first() }}</div>
                @endif

                <div class="buyer-form-heading">
                    <h2 data-form-heading>{{ $activeTab === 'login' ? 'Masuk Pembeli' : 'Daftar Akun Pembeli' }}</h2>
                    <p data-form-description>{{ $activeTab === 'login' ? 'Masuk ke akun WARUNGTRI Anda untuk kemudahan memesan sembako dan ambil belanjaan langsung tanpa antre di warung.' : 'Daftar ke akun WARUNGTRI Anda untuk kemudahan memesan sembako dan ambil belanjaan langsung tanpa antre di warung.' }}</p>
                </div>

                <form id="login-form" class="buyer-auth-form" method="POST" action="{{ route('login.store') }}" data-auth-form="login" @if ($activeTab !== 'login') hidden @endif>
                    @csrf
                    <input type="hidden" name="_form_tab" value="login">

                    <div class="buyer-info-banner" data-info-banner="login" @if ($activeTab !== 'login') hidden @endif>
                        <span aria-hidden="true">ⓘ</span>
                        <p>Pastikan data masuk sesuai dengan akun pembeli Anda.</p>
                    </div>

                    <div class="buyer-field">
                        <label for="buyer-login-email">Alamat Email <b>*</b></label>
                        <span class="buyer-input-wrap">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                            <input id="buyer-login-email" type="email" name="email" value="{{ old('email') }}" placeholder="Contoh: budi.santoso@email.com" maxlength="255" autocomplete="email" required>
                        </span>
                        @error('email') <small class="buyer-field-error">{{ $message }}</small> @enderror
                    </div>

                    <div class="buyer-field">
                        <label for="buyer-login-password">Kata Sandi Akun <b>*</b></label>
                        <span class="buyer-input-wrap">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/></svg>
                            <input id="buyer-login-password" type="password" name="password" placeholder="Masukkan kata sandi akun Anda" maxlength="255" autocomplete="current-password" data-password-input required>
                            <button class="buyer-password-toggle" type="button" aria-label="Tampilkan kata sandi" data-password-toggle>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                            </button>
                        </span>
                        @error('password') <small class="buyer-field-error">{{ $message }}</small> @enderror
                    </div>

                    <button class="buyer-submit" type="submit">Masuk ke Akun Pembeli <span aria-hidden="true">→</span></button>

                    <div class="buyer-divider"><span>ATAU DAFTAR SEBAGAI PELANGGAN BARU</span></div>
                    <div class="buyer-register-prompt">
                        <p><strong>Belum punya akun WARUNGTRI?</strong><span>Daftar sekarang hanya butuh 1 menit dan langsung bisa pesan sembako.</span></p>
                        <a href="{{ route('login', ['tab' => 'register']) }}" data-auth-switch="register">Daftar akun baru <span aria-hidden="true">→</span></a>
                    </div>
                </form>

                <form id="register-form" class="buyer-auth-form buyer-register-form" method="POST" action="{{ route('register') }}" data-auth-form="register" @if ($activeTab !== 'register') hidden @endif>
                    @csrf
                    <input type="hidden" name="_form_tab" value="register">

                    <div class="buyer-info-banner buyer-info-register" data-info-banner="register" @if ($activeTab !== 'register') hidden @endif>
                        <span aria-hidden="true">▣</span>
                        <p><strong>Informasi Pesanan &amp; Pengambilan Mandiri</strong><br>Pastikan nomor WhatsApp aktif untuk menerima informasi pesanan dan pengambilan.</p>
                    </div>

                    <div class="buyer-register-fields">
                        <div class="buyer-field">
                            <label for="buyer-register-name">Nama lengkap <b>*</b></label>
                            <span class="buyer-input-wrap">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg>
                                <input id="buyer-register-name" type="text" name="nama" value="{{ old('nama') }}" placeholder="Sesuai KTP / Tanda Pengenal" maxlength="100" autocomplete="name" required>
                            </span>
                            @error('nama') <small class="buyer-field-error">{{ $message }}</small> @enderror
                            <small class="buyer-field-hint">Digunakan sebagai nama saat mencocokkan pesanan.</small>
                        </div>

                        <div class="buyer-field">
                            <label for="buyer-register-phone">Nomor WhatsApp Aktif <b>*</b></label>
                            <span class="buyer-input-wrap">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-7l-5 3v-3H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z"/><path d="M8 9h8m-8 4h5"/></svg>
                                <input id="buyer-register-phone" type="tel" name="no_hp" value="{{ old('no_hp') }}" placeholder="Contoh: 081234567890" maxlength="20" autocomplete="tel" required>
                            </span>
                            @error('no_hp') <small class="buyer-field-error">{{ $message }}</small> @enderror
                            <small class="buyer-field-hint">Format angka langsung tanpa spasi atau tanda hubung.</small>
                        </div>

                        <div class="buyer-field buyer-field-full">
                            <label for="buyer-register-email">Alamat email aktif <b>*</b></label>
                            <span class="buyer-input-wrap">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                                <input id="buyer-register-email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" maxlength="255" autocomplete="email" required>
                            </span>
                            @error('email') <small class="buyer-field-error">{{ $message }}</small> @enderror
                        </div>

                        <div class="buyer-field">
                            <label for="buyer-register-password">Kata sandi akun <b>*</b></label>
                            <span class="buyer-input-wrap">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/></svg>
                                <input id="buyer-register-password" type="password" name="password" placeholder="Minimal 8 karakter" minlength="8" maxlength="255" autocomplete="new-password" data-password-input required>
                                <button class="buyer-password-toggle" type="button" aria-label="Tampilkan kata sandi" data-password-toggle>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                </button>
                            </span>
                            @error('password') <small class="buyer-field-error">{{ $message }}</small> @enderror
                            <small class="buyer-field-hint">Panjang minimal: <strong>8 karakter</strong></small>
                        </div>

                        <div class="buyer-field">
                            <label for="buyer-register-password-confirmation">Konfirmasi kata sandi <b>*</b></label>
                            <span class="buyer-input-wrap">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12h8m-4-4v8"/></svg>
                                <input id="buyer-register-password-confirmation" type="password" name="password_confirmation" placeholder="Ulangi kata sandi Anda" minlength="8" maxlength="255" autocomplete="new-password" data-password-input required>
                                <button class="buyer-password-toggle" type="button" aria-label="Tampilkan kata sandi" data-password-toggle>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                </button>
                            </span>
                        </div>
                    </div>

                    <button class="buyer-submit" type="submit"><span aria-hidden="true">♙</span> Daftar Akun Sekarang</button>
                    <div class="buyer-registration-security">
                        <span aria-hidden="true">♙</span>
                        <p>Data akun digunakan untuk mengakses layanan WARUNGTRI.</p>
                        <span class="buyer-security-tag">Peduli Warga</span>
                    </div>
                </form>
            </section>
        </div>
    </main>

    <script>
        (() => {
            const page = document.querySelector('[data-buyer-auth]');
            const forms = [...page.querySelectorAll('[data-auth-form]')];
            const switches = [...page.querySelectorAll('[data-auth-switch]')];
            const banners = [...page.querySelectorAll('[data-info-banner]')];
            const switchCopy = page.querySelector('[data-switch-copy]');
            const heading = page.querySelector('[data-form-heading]');
            const description = page.querySelector('[data-form-description]');

            const updateForm = (tab) => {
                page.dataset.activeTab = tab;
                forms.forEach((form) => {
                    form.hidden = form.dataset.authForm !== tab;
                });
                banners.forEach((banner) => {
                    banner.hidden = banner.dataset.infoBanner !== tab;
                });
                switchCopy.hidden = tab !== 'register';
                heading.textContent = tab === 'login' ? 'Masuk Pembeli' : 'Daftar Akun Pembeli';
                description.textContent = tab === 'login'
                    ? 'Masuk ke akun WARUNGTRI Anda untuk kemudahan memesan sembako dan ambil belanjaan langsung tanpa antre di warung.'
                    : 'Daftar ke akun WARUNGTRI Anda untuk kemudahan memesan sembako dan ambil belanjaan langsung tanpa antre di warung.';
                document.title = tab === 'login' ? 'Masuk Pembeli - WARUNGTRI' : 'Daftar Akun Pembeli - WARUNGTRI';
            };

            switches.forEach((link) => {
                link.addEventListener('click', (event) => {
                    event.preventDefault();
                    window.history.pushState({}, '', link.href);
                    updateForm(link.dataset.authSwitch);
                });
            });

            window.addEventListener('popstate', () => {
                const tab = new URLSearchParams(window.location.search).get('tab');
                updateForm(tab === 'register' ? 'register' : 'login');
            });

            page.querySelectorAll('[data-password-toggle]').forEach((button) => {
                button.addEventListener('click', () => {
                    const input = button.parentElement.querySelector('[data-password-input]');
                    const isPassword = input.type === 'password';

                    input.type = isPassword ? 'text' : 'password';
                    button.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                });
            });
        })();
    </script>
@endsection
