@extends('Seeker.layout')

@section('title', 'JobsKuy - Notifikasi')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Notifikasi</h2>

        @if ($notifications->whereNull('read_at')->count() > 0)
            <form action="{{ route('seeker.notifications.readAll') }}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-outline-primary">
                    Tandai Semua Dibaca
                </button>
            </form>
        @endif
    </div>

    @forelse ($notifications as $notification)
        <div class="card mb-3 {{ $notification->read_at ? '' : 'border-primary' }}">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <strong>
                            {{ $notification->data['job_title'] ?? 'Informasi Lamaran' }}
                        </strong>

                        <p class="mb-1">
                            {{ $notification->data['message'] ?? 'Ada pembaruan status lamaran.' }}
                        </p>

                        <small class="text-muted">
                            {{ $notification->created_at->format('d M Y, H:i') }}
                        </small>
                    </div>

                    @if (!$notification->read_at)
                        <span class="badge bg-primary">Baru</span>
                    @else
                        <span class="badge bg-secondary">Dibaca</span>
                    @endif
                </div>

                <form action="{{ route('seeker.notifications.read', $notification->id) }}"
                      method="POST" class="mt-3">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-primary">
                        Lihat Detail
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="text-center py-5">
            <h5>Belum Ada Notifikasi</h5>
            <p class="text-muted">Pembaruan status lamaran akan muncul di sini.</p>
        </div>
    @endforelse

    {{ $notifications->links() }}
</div>
@endsection