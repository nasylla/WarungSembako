@extends('layouts.app')

@section('title', 'Login Pemilik - WARUNGTRI')

@section('hide-footer', 'true')

@section('content')
    <main class="auth-page">
        <section class="auth-shell" aria-label="Login pemilik warung WARUNGTRI">
            <aside class="brand-panel">
                <div class="brand-group">
                    <div class="brand-mark">
                        <img src="{{ asset('images/logo-warungtri.png') }}" alt="Logo WARUNGTRI" class="brand-logo">
                    </div>
                    <div class="brand-copy">
                        <p class="eyebrow">PORTAL PEMILIK WARUNGTRI</p>
                        <h1>Kelola Warung Lebih Mudah</h1>
                        <p class="brand-description">Kelola operasional WARUNGTRI dengan lebih praktis melalui satu dashboard.</p>
                    </div>
                </div>
                <span class="brand-decoration" aria-hidden="true"></span>
            </aside>

            <section class="auth-panel">
                <header class="form-heading">
                    <p class="eyebrow">LOGIN PEMILIK</p>
                    <h2>Masuk ke Dashboard</h2>
                    <p>Gunakan email dan kata sandi akun pemilik warung.</p>
                </header>

                @if (session('status'))
                    <div class="notice notice-success" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="notice notice-error" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form class="auth-form" method="POST" action="{{ route('pemilik.login.store') }}">
                    @csrf

                    <label class="form-field">
                        <span>Email</span>
                        <input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
                        @error('email') <small class="field-error">{{ $message }}</small> @enderror
                    </label>

                    <label class="form-field">
                        <span>Kata sandi</span>
                        <input type="password" name="password" maxlength="255" autocomplete="current-password" required>
                        @error('password') <small class="field-error">{{ $message }}</small> @enderror
                    </label>

                    <button class="button button-primary" type="submit">Masuk</button>
                </form>
            </section>
        </section>
    </main>
@endsection
