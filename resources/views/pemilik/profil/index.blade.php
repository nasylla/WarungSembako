@extends('layouts.pemilik')

@section('title', 'Profil & Pengaturan - WARUNGTRI')
@section('breadcrumb', 'Beranda Admin / Profil & Pengaturan')
@section('header', 'Profil Admin & Pengaturan Toko')

@section('content')
    <section class="admin-page-heading"><div><p>Identitas &amp; Operasional</p><h2>Profil Admin &amp; Pengaturan Toko</h2><span>Perbarui identitas Admin serta lihat konfigurasi titik pengambilan warung.</span></div></section>

    <section class="admin-form-grid">
        <article class="admin-form-card">
            <h3>Informasi Akun Pemilik</h3>
            <form method="POST" action="{{ route('pemilik.profil.update') }}">
                @csrf @method('PATCH')
                <div class="admin-form-fields">
                    <div class="admin-field admin-field-full"><label for="nama">Nama Lengkap</label><input id="nama" name="nama" type="text" maxlength="100" value="{{ old('nama', $admin->nama) }}" required></div>
                    <div class="admin-field"><label for="email">Email</label><input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $admin->email) }}" required></div>
                    <div class="admin-field"><label for="no_hp">Nomor WhatsApp</label><input id="no_hp" name="no_hp" type="text" maxlength="20" value="{{ old('no_hp', $admin->no_hp) }}" required></div>
                    <div class="admin-field"><label for="password">Password Baru</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password"></div>
                    <div class="admin-field"><label for="password_confirmation">Konfirmasi Password</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password"></div>
                </div>
                <button class="admin-button" type="submit" style="margin-top:14px">Simpan Profil</button>
            </form>
        </article>

        <article class="admin-form-card">
            <h3>Konfigurasi Titik Pengambilan</h3>
            <form method="POST" action="{{ route('pemilik.profil.update') }}">
                @csrf @method('PATCH')
                <div class="admin-form-fields">
                    <div class="admin-field admin-field-full"><label for="nama_toko">Nama Toko</label><input id="nama_toko" name="nama_toko" type="text" maxlength="100" value="{{ old('nama_toko', $storeSettings?->nama_toko ?? $pickup['name']) }}" required></div>
                    <div class="admin-field admin-field-full"><label for="alamat_toko">Alamat Toko</label><textarea id="alamat_toko" name="alamat_toko" maxlength="1000" required>{{ old('alamat_toko', $storeSettings?->alamat ?? $pickup['address']) }}</textarea></div>
                    <div class="admin-field"><label for="jam_operasional">Jam Operasional</label><input id="jam_operasional" name="jam_operasional" type="text" maxlength="100" value="{{ old('jam_operasional', $storeSettings?->jam_operasional ?? $pickup['hours']) }}" required></div>
                    <div class="admin-field"><label for="telepon_toko">Nomor Telepon</label><input id="telepon_toko" name="telepon_toko" type="text" maxlength="20" value="{{ old('telepon_toko', $storeSettings?->telepon ?? $pickup['phone']) }}" required></div>
                    <div class="admin-field"><label for="map_url">URL Peta</label><input id="map_url" name="map_url" type="url" maxlength="1000" value="{{ old('map_url', $storeSettings?->map_url ?? $pickup['map_url']) }}"></div>
                    <div class="admin-field"><label for="kode_qris">Kode / Referensi QRIS</label><input id="kode_qris" name="kode_qris" type="text" maxlength="1000" value="{{ old('kode_qris', $storeSettings?->kode_qris) }}" placeholder="Kosongkan untuk menonaktifkan QRIS"></div>
                </div>

                <input type="hidden" name="nama" value="{{ old('nama', $admin->nama) }}">
                <input type="hidden" name="email" value="{{ old('email', $admin->email) }}">
                <input type="hidden" name="no_hp" value="{{ old('no_hp', $admin->no_hp) }}">

                <button class="admin-button" type="submit" style="margin-top:14px">Simpan Pengaturan Toko</button>
            </form>
        </article>
    </section>
@endsection
