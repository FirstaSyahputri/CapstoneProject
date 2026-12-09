
@extends('Seeker.layout')

@section('title', 'JobsKuy - Lamaran Saya')

@section('content')
<div class="lamaran-page">
    <div class="lamaran-heading">
        <div>
            <h1>Lamaran Saya</h1>
            <p>Pantau perkembangan lamaran pekerjaanmu.</p>
        </div>
        <a href="{{ route('seeker.home') }}" class="btn-cari">
            <i class="fa-solid fa-magnifying-glass"></i>
            Cari Lowongan
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @forelse($lamaran as $item)
        <article class="lamaran-card">
            <div class="lamaran-card-top">
                <div class="lamaran-icon">
                    <i class="fa-solid fa-briefcase"></i>
                </div>

                <div class="lamaran-info">
                    <h3>{{ $item->jobListing->title ?? 'Lowongan tidak tersedia' }}</h3>
                    <p>{{ $item->jobListing->address ?? 'Lokasi belum tersedia' }}</p>
                    <small>
                        Dikirim {{ $item->created_at?->format('d M Y') ?? '-' }}
                    </small>
                </div>

                @php
                    $status = strtolower($item->status ?? 'diproses');

                    $statusClass = match($status) {
                        'accepted', 'diterima' => 'status-accepted',
                        'rejected', 'ditolak' => 'status-rejected',
                        'interview', 'wawancara' => 'status-interview',
                        default => 'status-process'
                    };

                    $statusLabel = match($status) {
                        'accepted', 'diterima' => 'Diterima',
                        'rejected', 'ditolak' => 'Ditolak',
                        'interview', 'wawancara' => 'Wawancara',
                        'viewed', 'dilihat' => 'Dilihat',
                        'review', 'direview' => 'Berkas Direview',
                        default => 'Diproses'
                    };
                @endphp

                <span class="lamaran-status {{ $statusClass }}">
                    {{ $statusLabel }}
                </span>
            </div>

            <div class="lamaran-card-bottom">
                <span>
                    <i class="fa-regular fa-clock"></i>
                    {{ $item->jobListing->salary ?? 'Gaji tidak dicantumkan' }}
                </span>

                <a href="{{ route('seeker.lamaran.show', $item->id) }}">
                    Lihat Detail <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </article>
    @empty
        <div class="lamaran-empty">
            <i class="fa-regular fa-folder-open"></i>
            <h3>Belum Ada Lamaran</h3>
            <p>Lowongan yang kamu lamar akan muncul di halaman ini.</p>
            <a href="{{ route('seeker.home') }}" class="btn-cari">
                Cari Pekerjaan
            </a>
        </div>
    @endforelse

    <div class="lamaran-pagination">
        {{ $lamaran->links() }}
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/lamaran-saya.css') }}">
@endpush
