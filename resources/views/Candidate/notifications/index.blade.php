
@extends('Candidate.layout')

@section('title', 'Notifikasi | JobsKuy')

@section('content')

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-bold mb-1">Notifikasi</h2>
            <p class="text-secondary mb-0">
                Informasi terbaru mengenai status lamaran kamu.
            </p>
        </div>

        <span class="badge rounded-pill text-bg-primary px-3 py-2">
            {{ $unreadCount }} belum dibaca
        </span>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius: 14px;">

        <div class="card-body p-4">

            @forelse ($notifications as $notification)

                <a
                    href="{{ route('candidate.notifikasi.baca', $notification->id) }}"
                    class="d-block text-decoration-none text-dark mb-3 p-3 rounded-3 border
                    {{ $notification->read_at ? 'bg-white' : 'bg-light border-primary' }}"
                >

                    <div class="d-flex align-items-start gap-3">

                        <div
                            class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width: 45px; height: 45px; background: #EEF5FC; color: #4A90E2;"
                        >
                            <i class="fa-solid fa-bell"></i>
                        </div>

                        <div class="flex-grow-1">

                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">

                                <h6 class="fw-bold mb-2">
                                    {{ $notification->data['title'] ?? 'Notifikasi JobsKuy' }}
                                </h6>

                                @if (!$notification->read_at)
                                    <span class="badge text-bg-primary">
                                        Baru
                                    </span>
                                @else
                                    <span class="badge text-bg-secondary">
                                        Sudah dibaca
                                    </span>
                                @endif

                            </div>

                            <p class="text-secondary mb-2">
                                {{ $notification->data['message'] ?? '-' }}
                            </p>

                            <div class="small text-secondary">

                                <i class="fa-solid fa-briefcase me-1"></i>

                                {{ $notification->data['job_title'] ?? '-' }}

                                <span class="mx-2">•</span>

                                <i class="fa-regular fa-clock me-1"></i>

                                {{ $notification->created_at->format('d-m-Y H:i') }}

                            </div>

                        </div>

                    </div>

                </a>

            @empty

                <div class="text-center py-5">

                    <i class="fa-regular fa-bell-slash fa-3x text-secondary mb-3"></i>

                    <h5 class="fw-bold">Belum Ada Notifikasi</h5>

                    <p class="text-secondary mb-0">
                        Notifikasi terbaru akan muncul di sini.
                    </p>

                </div>

            @endforelse

            <div class="mt-3">
                {{ $notifications->links() }}
            </div>

        </div>

    </div>

</div>

@endsection
