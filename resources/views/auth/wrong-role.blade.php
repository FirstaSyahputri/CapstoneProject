@extends('auth.layout')

@section('title', 'Akses ditolak')

@section('content')
    <section class="auth-card" aria-labelledby="access-heading">
        <h1 id="access-heading">Halaman ini bukan untuk peranmu</h1>
        @if ($currentRole)
            <p class="auth-help">Kamu masuk sebagai {{ $currentRole->label() }}.</p>
            <p class="auth-footer"><a href="{{ route($currentRole->homeRoute()) }}">Kembali ke beranda</a></p>
        @else
            <p class="auth-help">Peran akunmu tidak dapat mengakses halaman ini.</p>
        @endif
        <form class="auth-form" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="auth-submit" type="submit">Keluar</button>
        </form>
    </section>
@endsection
