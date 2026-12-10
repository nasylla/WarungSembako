@extends('layouts.app')

@section('title', 'Dashboard Pemilik - WARUNGTRI')

@section('content')
    <main class="dashboard-page">
        <section class="dashboard-card">
            <p class="eyebrow">WARUNGTRI · PEMILIK</p>
            <h1>Dashboard Pemilik</h1>
            <p class="dashboard-welcome">Halo, {{ auth()->user()->nama }}. Anda berhasil masuk sebagai pemilik warung.</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="button button-primary" type="submit">Keluar</button>
            </form>
        </section>
    </main>
@endsection
