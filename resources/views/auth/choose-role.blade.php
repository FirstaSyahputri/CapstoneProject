@extends('auth.layout')

@section('title', 'Pilih peran')

@section('header-link')
    <a class="auth-text-link" href="{{ route('welcome') }}">Halaman awal</a>
@endsection

@section('content')
    <section class="auth-card" aria-labelledby="role-heading">
        @include('auth.role-options')
    </section>
@endsection
