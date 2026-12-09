@extends('auth.layout')

@section('title', 'Terlalu banyak percobaan')

@section('content')
    <section class="auth-card" aria-labelledby="throttle-heading">
        <h1 id="throttle-heading">Mohon tunggu</h1>
        <p class="auth-help">{{ $message }}</p>
    </section>
@endsection
