@extends('auth.layout')

@section('title', 'Selamat datang')
@section('shell-class', 'auth-shell--welcome')

@section('header-link')
    @auth
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="auth-text-link" type="submit">Keluar</button>
        </form>
    @endauth
@endsection

@section('content')
    <section class="auth-intro" aria-labelledby="welcome-heading">
        <p class="auth-kicker">Selamat datang di JobsKuy</p>
        <h1 id="welcome-heading">Cari kerja, atau temukan pelamar.</h1>
        <p class="auth-intro__lead">Temukan lowongan yang sesuai atau kelola perekrutan untuk usahamu dari satu tempat.</p>
    </section>

    <section class="auth-card" aria-labelledby="role-heading">
        @auth
            @php($activeRole = \App\Enums\UserRole::tryFrom((string) auth()->user()->role))
            <h2 id="role-heading">Akun JobsKuy</h2>
            @if ($activeRole)
                <p class="auth-help">Saat ini kamu masuk sebagai {{ $activeRole->label() }}.</p>
                <p class="auth-footer"><a class="auth-role-link auth-role-link--primary" href="{{ route($activeRole->homeRoute()) }}">Buka beranda</a></p>
            @else
                <p class="auth-help">Peran akun ini tidak tersedia di versi JobsKuy ini.</p>
            @endif
            <p class="auth-footer">Untuk berganti peran, pilih Keluar, lalu masuk dengan akun peran lain.</p>
        @else
            @include('auth.role-options')
        @endauth
    </section>
@endsection
