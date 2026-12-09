
@extends('Recruiter.layout')

@section('title', 'Detail Lowongan Kerja')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/color-palette.css') }}">
    <link rel="stylesheet" href="{{ asset('css/detail-lowongan.css') }}">

    {{-- Leaflet Map --}}
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >
@endpush

@section('content')
    <div class="detail-lowongan-page">

        <main class="dashboard-container">

            {{-- HEADER --}}
            <header class="header-section">
                <h1 class="page-title">Detail Lowongan Kerja</h1>
            </header>

            <div class="divider"></div>

            {{-- PESAN SUKSES --}}
            @if (session('success'))
                <div class="success-message" role="status">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            {{-- VALIDASI SERVER --}}
            @if ($errors->any())
                <div class="alert-validation" role="alert">
                    <div class="alert-validation-icon">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    </div>

                    <div class="alert-validation-content">
                        <strong>Periksa kembali data Anda</strong>
                        <p>Beberapa informasi belum sesuai.</p>

                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            {{-- FORM DETAIL LOWONGAN --}}
            <form
                action="{{ route('recruiter.job.update', ['jobListing' => $job->id]) }}"
                method="POST"
                id="jobDetailForm"
            >
                @csrf
                @method('PUT')

                <div class="detail-grid">

                    {{-- NAMA PEKERJAAN --}}
                    <div class="form-group">
                        <label class="form-label" for="title">
                            Nama Pekerjaan
                        </label>

                        <div class="view-mode" id="view-nama">
                            {{ $job->title }}
                        </div>

                        <div class="edit-mode" hidden>
                            <input
                                type="text"
                                id="title"
                                name="namaPekerjaan"
                                class="form-input"
                                value="{{ old('namaPekerjaan', $job->title) }}"
                                minlength="3"
                                maxlength="150"
                                required
                            >
                        </div>
                    </div>

                    {{-- BATAS MAKSIMAL PELAMAR --}}
                    <div class="form-group">
                        <label class="form-label" for="quota">
                            Batas Maksimal Pelamar Kerja
                        </label>

                        <div class="view-mode" id="view-batas">
                            {{ $job->quota }}
                        </div>

                        <div class="edit-mode" hidden>
                            <input
                                type="number"
                                id="quota"
                                name="kuota"
                                class="form-input"
                                value="{{ old('kuota', $job->quota) }}"
                                min="1"
                                max="1000"
                                step="1"
                                required
                            >
                        </div>
                    </div>

                    {{-- BATAS AKHIR LAMARAN --}}
                    <div class="form-group">
                        <label class="form-label" for="deadline">
                            Batas Akhir Lamaran
                        </label>

                        <div class="view-mode" id="view-deadline">
                            {{ $job->deadline
                                ? \Carbon\Carbon::parse($job->deadline)->translatedFormat('d F Y')
                                : 'Belum ditentukan' }}
                        </div>

                        <div class="edit-mode" hidden>
                            <input
                                type="date"
                                id="deadline"
                                name="deadline"
                                class="form-input"
                                value="{{ old(
                                    'deadline',
                                    $job->deadline
                                        ? \Carbon\Carbon::parse($job->deadline)->format('Y-m-d')
                                        : ''
                                ) }}"
                                min="{{ now()->toDateString() }}"
                                required
                            >
                        </div>
                    </div>

                    {{-- DESKRIPSI PEKERJAAN --}}
                    <div class="form-group full-width">
                        <label class="form-label" for="description">
                            Deskripsi Pekerjaan
                        </label>

                        <div class="view-mode" id="view-deskripsi">
                            {{ $job->description ?: 'Belum ada deskripsi.' }}
                        </div>

                        <div class="edit-mode" hidden>
                            <textarea
                                id="description"
                                name="deskripsi"
                                class="form-textarea"
                                minlength="10"
                                required
                            >{{ old('deskripsi', $job->description) }}</textarea>
                        </div>
                    </div>

                    {{-- SYARAT DOKUMEN TAMBAHAN --}}
                    <div class="form-group full-width">
                        <label class="form-label">
                            Syarat Dokumen Tambahan
                        </label>

                        {{-- MODE LIHAT --}}
                        <div class="view-mode">
                            <div class="badge-container" id="viewDocContainer">
                                @forelse ($job->syaratDokumen as $dokumen)
                                    <span class="doc-badge">
                                        <i
                                            class="fa-solid fa-file-lines"
                                            aria-hidden="true"
                                        ></i>

                                        {{ $dokumen->nama_dokumen }}
                                    </span>
                                @empty
                                    <span>Belum ada syarat dokumen.</span>
                                @endforelse
                            </div>
                        </div>

                        {{-- MODE EDIT --}}
                        <div class="edit-mode" hidden>
                            <div
                                class="badge-container"
                                id="editBadgeContainer"
                            >
                                @foreach ($job->syaratDokumen as $dokumen)
                                    <span class="doc-badge">

                                        <span>
                                            <i
                                                class="fa-solid fa-file-lines"
                                                aria-hidden="true"
                                            ></i>

                                            {{ $dokumen->nama_dokumen }}
                                        </span>

                                        <button
                                            type="button"
                                            class="remove-document"
                                            aria-label="Hapus dokumen {{ $dokumen->nama_dokumen }}"
                                        >
                                            &times;
                                        </button>

                                        <input
                                            type="hidden"
                                            name="dokumen[]"
                                            value="{{ $dokumen->nama_dokumen }}"
                                        >
                                    </span>
                                @endforeach
                            </div>

                            <div class="doc-input-wrapper">
                                <input
                                    type="text"
                                    id="inputNamaDokumen"
                                    class="form-input"
                                    placeholder="Contoh: SIM A"
                                    maxlength="30"
                                >

                                <button
                                    type="button"
                                    class="btn-action btn-ubah"
                                    id="btnTambahDokumen"
                                >
                                    + Tambah
                                </button>
                            </div>

                            <small id="errorMsgDokumen" hidden>
                                Nama dokumen wajib diisi, maksimal 30 karakter,
                                tidak boleh duplikat, dan minimal satu dokumen
                                harus tersedia.
                            </small>
                        </div>
                    </div>

                    {{-- RENTANG GAJI --}}
                    <div class="form-group">
                        <label class="form-label" for="salary">
                            Rentang Gaji
                        </label>

                        <div class="view-mode" id="view-gaji">
                            {{ $job->salary ?: 'Belum ditentukan' }}
                        </div>

                        <div class="edit-mode" hidden>
                            <input
                                type="text"
                                id="salary"
                                name="gaji"
                                class="form-input"
                                value="{{ old('gaji', $job->salary) }}"
                                maxlength="100"
                                required
                            >
                        </div>
                    </div>

                    {{-- STATUS LOWONGAN --}}
                    <div class="form-group">
                        <label class="form-label" for="status">
                            Status Lowongan
                        </label>

                        <div class="view-mode" id="view-status">
                            {{ $job->status ? 'Aktif' : 'Nonaktif' }}
                        </div>

                        <div class="edit-mode" hidden>
                            <label class="switch" for="status">
                                <input
                                    type="checkbox"
                                    id="status"
                                    name="status"
                                    value="1"
                                    @checked((bool) old('status', $job->status))
                                >

                                <span class="slider"></span>
                            </label>

                            <span>Aktifkan lowongan</span>
                        </div>
                    </div>

                    {{-- ALAMAT DAN LOKASI PEKERJAAN --}}
                    <div class="form-group full-width">

                        <label class="form-label">
                            Alamat Detail Pekerjaan
                        </label>

                        {{-- MODE LIHAT --}}
                        <div class="view-mode">
                            <div class="alamat-wrap">

                                <div
                                    id="jobLocationViewMap"
                                    class="job-location-map"
                                    data-latitude="{{ $job->latitude }}"
                                    data-longitude="{{ $job->longitude }}"
                                ></div>

                                <div
                                    class="alamat-value"
                                    id="view-alamat"
                                >
                                    {{ $job->address ?: 'Belum ditentukan' }}
                                </div>

                            </div>
                        </div>

                        {{-- MODE EDIT --}}
                        <div class="edit-mode" hidden>

                            <div class="location-edit-wrapper">

                                {{-- PENCARIAN LOKASI --}}
                                <div class="location-search">
                                    <input
                                        type="text"
                                        id="locationSearch"
                                        class="form-input"
                                        placeholder="Cari alamat atau nama tempat..."
                                    >

                                    <button
                                        type="button"
                                        id="searchLocationButton"
                                        class="btn-action btn-ubah"
                                    >
                                        <i class="fa-solid fa-magnifying-glass"></i>
                                        Cari
                                    </button>

                                    <button
                                        type="button"
                                        id="useMyLocation"
                                        class="btn-action btn-ubah"
                                    >
                                        <i class="fa-solid fa-location-crosshairs"></i>
                                        Lokasi Saya
                                    </button>
                                </div>

                                {{-- PETA INTERAKTIF --}}
                                <div
                                    id="jobLocationEditMap"
                                    class="job-location-map job-location-edit-map"
                                ></div>

                                {{-- PETUNJUK LOKASI --}}
                                <p
                                    id="locationMessage"
                                    class="location-message"
                                    aria-live="polite"
                                >
                                    Klik peta atau geser marker untuk memilih lokasi.
                                </p>

                                {{-- KOORDINAT TERPILIH --}}
                                <p
                                    id="selectedLocationText"
                                    class="selected-location-text"
                                >
                                    @if ($job->latitude !== null && $job->longitude !== null)
                                        Latitude: {{ $job->latitude }}
                                        | Longitude: {{ $job->longitude }}
                                    @else
                                        Belum ada lokasi yang dipilih.
                                    @endif
                                </p>

                                {{-- KOORDINAT UNTUK DATABASE --}}
                                <input
                                    type="hidden"
                                    name="latitude"
                                    id="latitude"
                                    value="{{ old('latitude', $job->latitude) }}"
                                >

                                <input
                                    type="hidden"
                                    name="longitude"
                                    id="longitude"
                                    value="{{ old('longitude', $job->longitude) }}"
                                >

                                {{-- ALAMAT MANUAL --}}
                                <label
                                    class="form-label"
                                    for="address"
                                >
                                    Alamat Lengkap
                                </label>

                                <textarea
                                    id="address"
                                    name="alamat"
                                    class="form-textarea"
                                    maxlength="2000"
                                    required
                                >{{ old('alamat', $job->address) }}</textarea>

                            </div>
                        </div>
                    </div>

                </div>

                {{-- TOMBOL AKSI --}}
                <div class="form-action-container">

                    <button
                        type="button"
                        id="btnToggleEdit"
                        class="btn-action btn-ubah"
                    >
                        Ubah
                    </button>

                    <a
                        href="{{ route('recruiter.lowongan.index') }}"
                        class="btn-action btn-kembali"
                    >
                        Kembali
                    </a>

                </div>

            </form>
        </main>

        {{-- MODAL KONFIRMASI SIMPAN --}}
        <div
            id="successModal"
            class="modal-overlay"
            hidden
            aria-hidden="true"
        >
            <div
                class="modal-card"
                role="dialog"
                aria-modal="true"
                aria-labelledby="modalTitle"
                aria-describedby="modalSubtitle"
                tabindex="-1"
            >

                <div
                    class="modal-icon-container"
                    aria-hidden="true"
                >
                    <i class="fa-solid fa-circle-question modal-check-icon"></i>
                </div>

                <h2 class="modal-title" id="modalTitle">
                    Simpan Perubahan?
                </h2>

                <p class="modal-subtitle" id="modalSubtitle">
                    Pastikan informasi lowongan sudah benar.
                </p>

                <div class="modal-btn-container">

                    <button
                        type="button"
                        class="btn-modal-cancel"
                        id="btnBatalSimpan"
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        class="modal-btn-ok"
                        id="btnKonfirmasiSimpan"
                    >
                        Ya, Simpan
                    </button>

                </div>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
    {{-- Leaflet harus dimuat sebelum detail-lowongan.js --}}
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script src="{{ asset('js/detail-lowongan.js') }}" defer></script>
@endpush
