@extends('layouts.pembeli')

@section('title', 'Profil Pembeli - WARUNGTRI')

@section('content')
    <main class="store-main profile-page">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('pembeli.home') }}">Beranda</a><span>/</span>
            <span>Profil Pembeli</span>
        </nav>

        <header class="profile-page-heading">
            <div class="page-intro">
                <p class="section-kicker">Akun pembeli</p>
                <h1>Profil &amp; Pengaturan</h1>
                <p>Kelola informasi, titik pengambilan, dan kata sandi akun.</p>
            </div>
            <span class="profile-account-badge">Akun Pembeli WARUNGTRI</span>
        </header>

        <div class="profile-layout">
            <aside class="profile-sidebar" aria-label="Navigasi profil">
                <section class="profile-identity">
                    <div class="profile-avatar-wrap">
                        @if ($user->profile_photo_path)
                            <img class="profile-avatar profile-avatar-large profile-avatar-photo" src="{{ route('pembeli.profile.photo') }}" alt="Foto profil {{ $user->account_display_name }}">
                        @else
                            <span class="profile-avatar profile-avatar-large" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.3"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/></svg>
                            </span>
                        @endif
                        <form method="POST" action="{{ route('pembeli.profile.photo.update') }}" enctype="multipart/form-data" class="profile-photo-form">
                            @csrf
                            <label class="profile-photo-button" for="profile_photo" title="Pilih foto profil" aria-label="Pilih foto profil">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4m-4 4 4-4 4 4M5 14v5h14v-5"/></svg>
                            </label>
                            <input id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                            <button class="profile-photo-submit" type="submit">Simpan Foto</button>
                        </form>
                    </div>

                    <div class="profile-identity-copy">
                        <h2>{{ $user->account_display_name }}</h2>
                        <p>{{ $user->nama_panggilan ? 'Panggilan: '.$user->nama_panggilan : 'Pembeli WARUNGTRI' }}</p>
                    </div>

                    <dl class="profile-contact-list">
                        <div>
                            <dt>Nomor WhatsApp / HP</dt>
                            <dd>{{ $user->no_hp }}</dd>
                        </div>
                        <div>
                            <dt>Email</dt>
                            <dd>{{ $user->email }}</dd>
                        </div>
                    </dl>

                    <div class="profile-stat-grid">
                        <article>
                            <span>Pesanan Selesai</span>
                            <strong>{{ $completedOrderCount }}</strong>
                            <small>Total transaksi selesai</small>
                        </article>
                        <article>
                            <span>Total Belanja</span>
                            <strong>Rp {{ number_format($completedSpending, 0, ',', '.') }}</strong>
                            <small>Dari pesanan selesai</small>
                        </article>
                    </div>

                    <div class="profile-routine-pickup">
                        <span class="profile-small-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M3 10h18v10H3zM2 10l2-6h16l2 6M8 20v-6h4v6"/></svg>
                        </span>
                        <span><strong>Titik Pengambilan Rutin</strong><small>{{ $pickup['name'] }} &middot; {{ $pickup['address'] }}</small></span>
                    </div>
                </section>

                <nav class="profile-side-nav" aria-label="Menu akun">
                    <a class="is-active" data-profile-nav href="#profile-details">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M6.5 17a2.5 2.5 0 0 1 5 0M14 9h3M14 13h3M14 17h3"/></svg>
                        <span>Informasi Profil dan Kontak</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                    </a>
                    <a data-profile-nav href="#profile-security">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>
                        <span>Keamanan &amp; Kata Sandi</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                    </a>
                    <a data-profile-nav href="#profile-preferences">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h9M17 7h3M4 17h3m5 0h8M13 4v6M9 14v6"/></svg>
                        <span>Pengambilan dan Pembayaran</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                    </a>
                    <a data-profile-nav href="#profile-help">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.6 2.6 0 1 1 4.7 1.5c-1.1 1.2-2.2 1.5-2.2 3M12 17h.01"/></svg>
                        <span>Bantuan &amp; Kontak Warung</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="profile-logout-form">
                        @csrf
                        <button type="submit">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5v16h5M14 8l4 4-4 4M8 12h10"/></svg>
                            <span>Keluar dari Akun</span><small>Logout</small>
                        </button>
                    </form>
                </nav>
            </aside>

            <div class="profile-content">
                <section class="profile-panel" id="profile-details" aria-labelledby="profile-details-title">
                    <div class="profile-panel-heading">
                        <span class="profile-panel-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M6.5 17a2.5 2.5 0 0 1 5 0M14 9h3M14 13h3"/></svg>
                        </span>
                        <div>
                            <h2 id="profile-details-title">Informasi Profil dan Kontak</h2>
                            <p>Data ini digunakan untuk menghubungi Anda saat menyiapkan pesanan.</p>
                        </div>
                        <span class="profile-panel-tag">Profil Pembeli</span>
                    </div>

                    <form method="POST" action="{{ route('pembeli.profile.update') }}" class="profile-form">
                        @csrf
                        @method('PUT')

                        <div class="profile-form-grid">
                            <label class="profile-field" for="nama">
                                <span>Nama Lengkap <strong>*</strong></span>
                                <input id="nama" name="nama" type="text" value="{{ old('nama', $user->nama) }}" maxlength="100" autocomplete="name" required>
                                <small>Nama yang digunakan pada pesanan.</small>
                            </label>
                            <label class="profile-field" for="nama_panggilan">
                                <span>Nama Panggilan di Warung</span>
                                <input id="nama_panggilan" name="nama_panggilan" type="text" value="{{ old('nama_panggilan', $user->nama_panggilan) }}" maxlength="100" autocomplete="nickname">
                                <small>Nama panggilan untuk mengenali pesanan Anda.</small>
                            </label>
                            <label class="profile-field" for="no_hp">
                                <span>Nomor WhatsApp Aktif <strong>*</strong></span>
                                <input id="no_hp" name="no_hp" type="tel" value="{{ old('no_hp', $user->no_hp) }}" pattern="[0-9]{10,13}" minlength="10" maxlength="13" autocomplete="tel" required>
                                <small>Gunakan 10 sampai 13 digit angka.</small>
                            </label>
                            <label class="profile-field" for="email">
                                <span>Alamat Email <strong>*</strong></span>
                                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email" required>
                                <small>Email harus valid dan belum digunakan akun lain.</small>
                            </label>
                            <label class="profile-field profile-field-full" for="catatan_pengambilan">
                                <span>Catatan Pengambilan Rutin <small>(Opsional)</small></span>
                                <textarea id="catatan_pengambilan" name="catatan_pengambilan" maxlength="500" rows="2" placeholder="Contoh: biasa ambil sepulang kerja pukul 17.30">{{ old('catatan_pengambilan', $user->catatan_pengambilan) }}</textarea>
                                <small>Catatan ini tersimpan untuk pesanan berikutnya.</small>
                            </label>
                        </div>

                        <div class="profile-form-actions">
                            <a class="button button-muted" href="{{ route('pembeli.profile.edit') }}">Batal</a>
                            <button class="button button-primary" type="submit">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h12l3 3v13H4V4zM8 4v6h8V4M8 20v-6h8v6"/></svg>
                                Simpan Profil
                            </button>
                        </div>
                    </form>
                </section>

                <section class="profile-panel" id="profile-security" aria-labelledby="profile-security-title">
                    <div class="profile-panel-heading">
                        <span class="profile-panel-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 3 19 6v5c0 4.5-2.8 7.8-7 10-4.2-2.2-7-5.5-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div>
                            <h2 id="profile-security-title">Ubah Kata Sandi</h2>
                            <p>Perbarui kata sandi akun Anda.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('pembeli.profile.password') }}" class="profile-form profile-password-form">
                        @csrf
                        @method('PUT')

                        <div class="profile-field">
                            <label for="current_password">Kata Sandi Saat Ini <strong>*</strong></label>
                            <div class="profile-password-wrap">
                                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                                <button class="profile-password-toggle" type="button" aria-label="Tampilkan kata sandi saat ini" aria-pressed="false" data-password-toggle="current_password">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                </button>
                            </div>
                            @error('current_password')<small class="profile-field-error">{{ $message }}</small>@enderror
                        </div>

                        <div class="profile-form-grid">
                            <div class="profile-field">
                                <label for="password">Kata Sandi Baru <strong>*</strong></label>
                                <div class="profile-password-wrap">
                                    <input id="password" name="password" type="password" minlength="8" maxlength="255" autocomplete="new-password" required>
                                    <button class="profile-password-toggle" type="button" aria-label="Tampilkan kata sandi baru" aria-pressed="false" data-password-toggle="password">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                    </button>
                                </div>
                                <small>Minimal 8 karakter.</small>
                            </div>
                            <div class="profile-field">
                                <label for="password_confirmation">Konfirmasi Kata Sandi Baru <strong>*</strong></label>
                                <div class="profile-password-wrap">
                                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="255" autocomplete="new-password" required>
                                    <button class="profile-password-toggle" type="button" aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false" data-password-toggle="password_confirmation">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                    </button>
                                </div>
                                @error('password')<small class="profile-field-error">{{ $message }}</small>@enderror
                            </div>
                        </div>

                        <div class="profile-password-strength" aria-live="polite">
                            <div class="profile-strength-caption"><span>Kekuatan Kata Sandi</span><strong id="password-strength-label">Belum diisi</strong></div>
                            <div class="profile-strength-meter" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                        </div>

                        <div class="profile-form-actions">
                            <button class="button button-muted" type="submit">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v3M12 18v3M4.6 5.6l2.1 2.1m10.6 10.6 2.1 2.1M3 12h3m12 0h3M4.6 18.4l2.1-2.1M17.3 7.7l2.1-2.1"/><circle cx="12" cy="12" r="6"/></svg>
                                Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </section>

                <section class="profile-panel" id="profile-preferences" aria-labelledby="profile-preferences-title">
                    <div class="profile-panel-heading">
                        <span class="profile-panel-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M4 7h9M17 7h3M4 17h3m5 0h8M13 4v6M9 14v6"/></svg>
                        </span>
                        <div>
                            <h2 id="profile-preferences-title">Pengambilan dan Pembayaran</h2>
                            <p>Atur preferensi yang digunakan saat membuat pesanan.</p>
                        </div>
                    </div>

                    <article class="profile-preference-row">
                        <span class="profile-preference-icon profile-preference-location" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        </span>
                        <div class="profile-preference-copy">
                            <small>Titik Pengambilan</small>
                            <strong>{{ $pickup['name'] }}</strong>
                            <p>{{ $pickup['address'] }}</p>
                        </div>
                        <a class="button button-muted profile-preference-action" href="{{ $pickup['map_url'] }}" target="_blank" rel="noopener noreferrer">Ubah Lokasi</a>
                    </article>

                    <article class="profile-preference-row profile-payment-preference">
                        <span class="profile-preference-icon profile-preference-payment" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M4 6h16v12H4zM4 10h16M8 15h3"/><path d="M8 3v3M16 3v3"/></svg>
                        </span>
                        <div class="profile-preference-copy">
                            <small>Metode Pembayaran</small>
                            <strong>
                                @switch($user->preferred_payment)
                                    @case('qris') QRIS @break
                                    @case('tunai_saat_ambil') Tunai di Kasir @break
                                    @default Belum dipilih
                                @endswitch
                            </strong>
                            <p>Metode pembayaran yang dapat dipilih saat checkout.</p>
                        </div>
                        <form method="POST" action="{{ route('pembeli.profile.payment-preference') }}" class="profile-payment-form">
                            @csrf
                            @method('PUT')
                            <fieldset>
                                <legend class="sr-only">Pilih metode pembayaran favorit</legend>
                                <label>
                                    <input type="radio" name="preferred_payment" value="tunai_saat_ambil" @checked(old('preferred_payment', $user->preferred_payment) === 'tunai_saat_ambil') required>
                                    <span>Tunai di Kasir</span>
                                </label>
                                <label class="{{ $qrisEnabled ? '' : 'is-unavailable' }}">
                                    <input type="radio" name="preferred_payment" value="qris" @checked(old('preferred_payment', $user->preferred_payment) === 'qris') @disabled(! $qrisEnabled)>
                                    <span>QRIS{{ $qrisEnabled ? '' : ' (belum tersedia)' }}</span>
                                </label>
                            </fieldset>
                            <button class="button button-muted profile-preference-action" type="submit">Pilih Opsi</button>
                        </form>
                    </article>

                    <article class="profile-preference-row profile-notification-preference">
                        <span class="profile-preference-icon profile-preference-notification" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/><path d="M4 4 2.5 2.5M20 4l1.5-1.5"/></svg>
                        </span>
                        <div class="profile-preference-copy">
                            <small>Notifikasi WhatsApp Pesanan</small>
                            <strong>{{ $user->notify_whatsapp_ready ? 'Preferensi aktif' : 'Preferensi nonaktif' }}</strong>
                            <p>Preferensi ini tersimpan di akun; pengiriman WhatsApp otomatis belum terintegrasi.</p>
                        </div>
                        <form method="POST" action="{{ route('pembeli.profile.whatsapp-preference') }}" class="profile-notification-form">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="notify_whatsapp_ready" value="0">
                            <label class="profile-switch">
                                <span class="sr-only">Aktifkan preferensi notifikasi WhatsApp</span>
                                <input type="checkbox" name="notify_whatsapp_ready" value="1" role="switch" @checked(old('notify_whatsapp_ready', $user->notify_whatsapp_ready))>
                                <span class="profile-switch-track" aria-hidden="true"></span>
                            </label>
                            <button class="button button-muted profile-preference-action" type="submit">Simpan Pilihan</button>
                        </form>
                    </article>
                </section>

                <section class="profile-panel" id="profile-help" aria-labelledby="profile-help-title">
                    <div class="profile-panel-heading">
                        <span class="profile-panel-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M4 5h16v12h-9l-5 3v-3H4z"/><path d="M8 9h8M8 13h5"/></svg>
                        </span>
                        <div>
                            <h2 id="profile-help-title">Bantuan dan Kontak Warung</h2>
                            <p>Hubungi warung untuk bantuan pengambilan atau status pesanan.</p>
                        </div>
                    </div>
                    <div class="profile-help-grid">
                        @if ($whatsappUrl)
                            <a class="profile-help-action" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">
                                <span>WhatsApp Warung</span>
                                <strong>{{ $pickup['phone'] }}</strong>
                            </a>
                        @endif
                        <a class="profile-help-action" href="{{ $pickup['map_url'] }}" target="_blank" rel="noopener noreferrer">
                            <span>Titik Pengambilan</span>
                            <strong>{{ $pickup['address'] }}</strong>
                        </a>
                        <a class="profile-help-action" href="{{ route('pembeli.orders.index') }}">
                            <span>Lihat Pesanan</span>
                            <strong>Riwayat Belanja</strong>
                        </a>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.passwordToggle);
                const isVisible = input.type === 'text';

                input.type = isVisible ? 'password' : 'text';
                button.setAttribute('aria-pressed', String(!isVisible));
                button.setAttribute('aria-label', `${isVisible ? 'Tampilkan' : 'Sembunyikan'} ${input.labels[0].textContent.replace('*', '').trim().toLowerCase()}`);
            });
        });

        const passwordInput = document.getElementById('password');
        const strengthLabel = document.getElementById('password-strength-label');
        const strengthMeter = document.querySelector('.profile-strength-meter');

        passwordInput.addEventListener('input', () => {
            const password = passwordInput.value;
            const score = [
                password.length >= 8,
                /[a-z]/.test(password) && /[A-Z]/.test(password),
                /\d/.test(password),
                /[^A-Za-z0-9]/.test(password),
            ].filter(Boolean).length;
            const labels = ['Lemah', 'Lemah', 'Cukup', 'Baik', 'Kuat'];

            strengthLabel.textContent = password.length === 0 ? 'Belum diisi' : labels[score];
            strengthMeter.dataset.score = password.length === 0 ? '0' : String(score);
        });

        const profileNavLinks = document.querySelectorAll('[data-profile-nav]');
        const updateActiveProfileLink = () => {
            const activeHash = window.location.hash || '#profile-details';

            profileNavLinks.forEach((link) => {
                link.classList.toggle('is-active', link.hash === activeHash);
            });
        };

        window.addEventListener('hashchange', updateActiveProfileLink);
        updateActiveProfileLink();
    </script>
@endsection
