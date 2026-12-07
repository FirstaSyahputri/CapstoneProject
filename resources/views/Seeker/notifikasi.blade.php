@extends('Seeker.layout')

@section('title', 'Notifikasi | JobsKuy')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/notifikasi-seeker.css') }}">
@endpush

@section('content')
<div class="nt-page">

    <div class="nt-head">
        <div>
            <h1>Notifikasi</h1>
            <p>Kabar terbaru tentang status lamaran Anda.</p>
        </div>

        @if ($notifications->whereNull('read_at')->count())
            <form method="POST" action="{{ route('notifikasi.readAll') }}">
                @csrf
                <button type="submit" class="nt-link-btn">Tandai semua dibaca</button>
            </form>
        @endif
    </div>

    <div class="nt-list">
        @forelse ($notifications as $n)
            @php
                $unread = is_null($n->read_at);
                $key = $n->data['status'] ?? 'pending';
            @endphp

            <a href="{{ route('notifikasi.open', $n->id) }}" class="nt-item {{ $unread ? 'nt-item--unread' : '' }}">
                <div class="nt-item-row">
                    <div class="nt-icon"><i class="fa-regular fa-bell"></i></div>

                    <div class="nt-body">
                        <p class="nt-msg">{{ $n->data['message'] ?? 'Status lamaran berubah' }}</p>

                        <div class="nt-meta">
                            <span class="nt-badge nt-badge--{{ $key }}">{{ $n->data['status_label'] ?? '' }}</span>
                            <span class="nt-time">{{ $n->created_at->locale('id')->diffForHumans() }}</span>
                        </div>
                    </div>

                    @if ($unread)
                        <span class="nt-dot" aria-label="Belum dibaca"></span>
                    @endif
                </div>
            </a>
        @empty
            <div class="nt-empty">
                <div class="nt-empty-icon"><i class="fa-regular fa-bell-slash"></i></div>
                <strong>Belum ada notifikasi</strong>
                <span>Kabar status lamaran Anda akan muncul di sini.</span>
            </div>
        @endforelse
    </div>

</div>
@endsection
