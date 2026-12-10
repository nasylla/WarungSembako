@extends('layouts.app')

@section('title', 'WARUNGTRI - Belanja Harian')

@section('content')
    <main class="public-page">
        <header class="public-header">
            <a class="public-brand" href="{{ route('home') }}" aria-label="WARUNGTRI">
                <img src="{{ asset('images/logo-warungtri.png') }}" alt="Logo WARUNGTRI">
                <span>WARUNGTRI</span>
            </a>

            <nav class="public-nav" aria-label="Navigasi akun">
                <a class="public-login-link" href="{{ route('login') }}">Masuk</a>
                <a class="public-owner-link" href="{{ route('pemilik.login') }}">Login Pemilik</a>
            </nav>
        </header>

        <section class="public-hero">
            <p class="eyebrow">Rasa dekat, belanja mudah</p>
            <h1>Kebutuhan harian, lebih dekat dengan Anda.</h1>
            <p>Masuk ke akun pembeli untuk melanjutkan pengalaman belanja di WARUNGTRI.</p>
            <a class="button button-primary" href="{{ route('login') }}">Masuk sebagai pembeli</a>
        </section>
    </main>
@endsection
