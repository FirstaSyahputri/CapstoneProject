@extends('Recruiter.layout')

@section('title', $title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard-recruiter.css') }}">
@endpush

@section('content')
    <section class="dr-panel" aria-labelledby="placeholder-title">
        <h1 id="placeholder-title">{{ $title }}</h1>
        <p>{{ $description }}</p>
        <a href="{{ route('recruiter.dashboard') }}">Kembali ke Dashboard</a>
    </section>
@endsection
