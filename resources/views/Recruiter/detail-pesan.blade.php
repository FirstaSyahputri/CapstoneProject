
@extends('Recruiter.layout')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="{{ route('recruiter.pesan.index') }}"
           class="btn btn-light border">
            <i class="fas fa-arrow-left"></i>
        </a>

        <div>
            <h3 class="fw-bold mb-1">Detail Pesan</h3>
            <p class="text-muted mb-0">
                Riwayat komunikasi terkait lamaran kandidat.
            </p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Periksa kembali data yang dimasukkan:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Informasi Kandidat -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3">
                <div class="candidate-avatar">
                    {{ strtoupper(substr($application->applicant->name ?? 'K', 0, 1)) }}
                </div>

                <div>
                    <h5 class="fw-bold mb-1">
                        {{ $application->applicant->name ?? 'Kandidat' }}
                    </h5>

                    <div class="text-muted">
                        {{ $application->jobListing->title ?? 'Lowongan tidak tersedia' }}
                    </div>

                    <small class="text-muted">
                        {{ $application->applicant->email ?? '-' }}
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Undangan Wawancara -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                <i class="fas fa-calendar-check me-2 text-primary"></i>
                Kirim Undangan Wawancara
            </h5>

            <small class="text-muted">
                Masukkan jadwal wawancara untuk kandidat ini.
            </small>
        </div>

        <div class="card-body p-4">
            <form action="{{ route('recruiter.pesan.undangan.store', $application->id) }}"
                  method="POST">

                @csrf

                <div class="row">

                    <!-- Tanggal Wawancara -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Tanggal Wawancara
                        </label>

                        <div class="interview-input">
                            <i class="fas fa-calendar-alt"></i>

                            <input type="date"
                                   name="interview_date"
                                   class="form-control"
                                   min="{{ date('Y-m-d') }}"
                                   value="{{ old('interview_date') }}"
                                   required>
                        </div>
                    </div>

                    <!-- Waktu Wawancara -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            Waktu Wawancara
                        </label>

                        <input type="time"
                               name="interview_time"
                               class="form-control time-input"
                               value="{{ old('interview_time') }}"
                               required>
                    </div>

                </div>

                <!-- Lokasi Wawancara -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Lokasi atau Media Wawancara
                    </label>

                    <div class="interview-input">
                        <i class="fas fa-map-marker-alt"></i>

                        <input type="text"
                               name="interview_location"
                               class="form-control"
                               placeholder="Contoh: Kantor perusahaan atau Google Meet"
                               value="{{ old('interview_location') }}"
                               maxlength="255"
                               required>
                    </div>
                </div>

                <!-- Catatan Tambahan -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Catatan Tambahan
                        <span class="text-muted fw-normal">(Opsional)</span>
                    </label>

                    <textarea name="interview_note"
                              class="form-control interview-textarea"
                              rows="3"
                              maxlength="2000"
                              placeholder="Masukkan informasi tambahan untuk kandidat">{{ old('interview_note') }}</textarea>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-paper-plane me-2"></i>
                        Kirim Undangan
                    </button>
                </div>

            </form>
        </div>
    </div>

    <!-- Riwayat Pesan -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                Riwayat Pesan
            </h5>

            <small class="text-muted">
                {{ $application->messages->count() }} pesan
            </small>
        </div>

        <div class="card-body p-4">

            @forelse ($application->messages as $message)
                <div class="message-item mb-4">

                    <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                        <div>
                            <span class="badge bg-primary-subtle text-primary">
                                {{ $message->sender_type === 'recruiter' ? 'Recruiter' : 'Sistem' }}
                            </span>

                            <h6 class="fw-bold mt-2 mb-0">
                                {{ $message->title }}
                            </h6>
                        </div>

                        <small class="text-muted text-nowrap">
                            {{ $message->created_at->format('d M Y, H:i') }}
                        </small>
                    </div>

                    <div class="message-content">
                        {{ $message->body }}
                    </div>

                </div>
            @empty
                <p class="text-muted text-center mb-0">
                    Belum ada riwayat pesan.
                </p>
            @endforelse

        </div>
    </div>

</div>
@endsection

@push('styles')
<style>
    .candidate-avatar {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: #e8efff;
        color: #3156a3;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        font-weight: 700;
        flex-shrink: 0;
    }

    /* Input tanggal dan lokasi */
    .interview-input {
        position: relative;
        display: flex;
        align-items: center;
    }

    .interview-input i {
        position: absolute;
        left: 14px;
        color: #6b7280;
        font-size: 15px;
        z-index: 2;
        pointer-events: none;
    }

    .interview-input .form-control {
        height: 46px;
        padding-left: 42px;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        font-size: 14px;
        color: #374151;
        background-color: #fff;
        cursor: pointer;
    }

    .interview-input .form-control:focus {
        border-color: #86b7fe;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.10);
    }

    /* Input waktu tanpa ikon tambahan */
    .time-input {
        height: 46px;
        padding: 10px 14px;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        font-size: 14px;
        color: #374151;
        cursor: pointer;
    }

    .time-input:focus {
        border-color: #86b7fe;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.10);
    }

    /* Catatan tambahan */
    .interview-textarea {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        font-size: 14px;
        padding: 12px 14px;
        resize: vertical;
    }

    .interview-textarea:focus {
        border-color: #86b7fe;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.10);
    }

    /* Riwayat pesan */
    .message-item {
        padding-bottom: 22px;
        border-bottom: 1px solid #eee;
    }

    .message-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
        margin-bottom: 0 !important;
    }

    .message-content {
        background: #f8f9fc;
        border-radius: 10px;
        padding: 16px;
        color: #444;
        line-height: 1.7;
        white-space: pre-line;
    }
</style>
@endpush
