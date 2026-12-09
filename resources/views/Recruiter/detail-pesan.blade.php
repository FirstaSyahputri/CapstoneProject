
@extends('Recruiter.layout')

@section('title', 'Detail Pesan')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/detail-pesan.css') }}?v={{ time() }}">
@endpush

@section('content')
<div class="container-fluid py-4 chat-page">

    <div class="chat-page-header">
        <a href="{{ route('recruiter.pesan.index') }}" class="chat-back-button">
            <i class="fas fa-arrow-left"></i>
        </a>

        <div>
            <h3>Detail Pesan</h3>
            <p>Riwayat pesan resmi terkait lamaran kandidat.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <div class="chat-card">

        <div class="chat-card-header">
            <div class="chat-header-avatar">
                <i class="fas fa-comments"></i>
            </div>

            <div class="chat-header-information">
                <h5>Riwayat Pesan</h5>
                <p>{{ $application->applicant->name ?? 'Kandidat' }}</p>
            </div>

            <span class="chat-count">
                {{ $application->messages->count() }} pesan
            </span>
        </div>

        <div class="chat-messages">

            @forelse ($application->messages as $message)

                @php
                    $isRecruiter = $message->sender_type === 'recruiter';
                @endphp

                <div class="chat-message {{ $isRecruiter ? 'chat-message-right' : 'chat-message-left' }}">

                    <div class="chat-message-content">

                        <div class="chat-sender">
                            <i class="fas {{ $isRecruiter ? 'fa-building' : 'fa-bell' }}"></i>
                            {{ $isRecruiter ? 'JobsKuy Recruiter' : 'JobsKuy' }}
                        </div>

                        <div class="chat-bubble">

                            <div class="chat-message-title">
                                {{ $message->title }}
                            </div>

                            <div class="chat-message-body">
                                {!! nl2br(e($message->body)) !!}
                            </div>

                            <div class="chat-message-footer">

                                <span class="chat-message-time">
                                    {{ $message->created_at->format('d M Y, H:i') }}
                                </span>

                                <form
                                    action="{{ route('recruiter.pesan.message.destroy', [
                                        'application' => $application->id,
                                        'message' => $message->id
                                    ]) }}"
                                    method="POST"
                                    onsubmit="return confirm('Apakah kamu yakin ingin menghapus pesan ini? Pesan yang dihapus tidak dapat dikembalikan.');"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="chat-delete-button"
                                        title="Hapus pesan"
                                    >
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>

                            </div>

                        </div>

                    </div>

                </div>

            @empty

                <div class="chat-empty">
                    <i class="far fa-comment-dots"></i>
                    <h5>Belum Ada Pesan</h5>
                    <p>Pesan resmi terkait lamaran kandidat akan muncul di sini.</p>
                </div>

            @endforelse

        </div>

    </div>

</div>
@endsection
