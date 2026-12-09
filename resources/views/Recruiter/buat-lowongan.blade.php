
@extends('Recruiter.layout')

@section('title', 'Buat Lowongan Baru')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/color-palette.css') }}">
<link rel="stylesheet" href="{{ asset('css/buat-lowongan.css') }}">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
<div class="buat-lowongan-page">

    <div class="page-heading">
        <div>
            <h1>Buat Lowongan Baru</h1>
            <p>Lengkapi informasi berikut untuk membuka kesempatan kerja baru.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="validation-summary" role="alert">
            <strong><i class="fa-solid fa-circle-exclamation"></i> Periksa kembali data yang diisi.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        id="formLowongan"
        action="{{ route('recruiter.lowongan.store') }}"
        method="POST"
        novalidate
    >
        @csrf

        {{-- INFORMASI PEKERJAAN --}}
        <section class="form-section">
            <div class="section-heading">
                <span class="section-icon">
                    <i class="fa-solid fa-briefcase"></i>
                </span>
                <div>
                    <h2>Informasi Pekerjaan</h2>
                    <p>Masukkan informasi dasar mengenai pekerjaan.</p>
                </div>
            </div>

            <div class="field">
                <label for="namaPekerjaan">Nama Pekerjaan <span>*</span></label>
                <input
                    type="text"
                    id="namaPekerjaan"
                    name="namaPekerjaan"
                    value="{{ old('namaPekerjaan') }}"
                    placeholder="Contoh: Kasir Toko"
                    required
                >
                <small class="error"></small>
            </div>

            <div class="field">
                <label for="deskripsi">Deskripsi Pekerjaan <span>*</span></label>
                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    rows="6"
                    placeholder="Jelaskan tanggung jawab, tugas, dan kualifikasi pekerjaan..."
                    required
                >{{ old('deskripsi') }}</textarea>
                <small class="error"></small>
            </div>
        </section>

        {{-- LOKASI PEKERJAAN --}}
        <section class="form-section">
            <div class="section-heading">
                <span class="section-icon">
                    <i class="fa-solid fa-location-dot"></i>
                </span>
                <div>
                    <h2>Lokasi Pekerjaan</h2>
                    <p>Tentukan alamat dan titik lokasi tempat bekerja.</p>
                </div>
            </div>

            <div class="field">
                <label for="alamat">Alamat Detail Pekerjaan <span>*</span></label>
                <textarea
                    id="alamat"
                    name="alamat"
                    rows="3"
                    placeholder="Masukkan nama jalan, nomor bangunan, kelurahan, kecamatan, dan kota..."
                    required
                >{{ old('alamat') }}</textarea>
                <small class="error"></small>
            </div>

            <div class="location-picker-section">
                <div class="location-picker-heading">
                    <div>
                        <h3>Titik Lokasi Tempat Kerja</h3>
                        <p>
                            Pilih lokasi yang tepat agar pelamar dapat
                            mengetahui jarak tempat kerja.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    id="openLocationPicker"
                    class="btn-location-picker"
                >
                    <i class="fa-solid fa-map-location-dot"></i>
                    Pilih Lokasi pada Peta
                </button>

                <div id="selectedLocationInfo" class="selected-location-info">
                    <i class="fa-solid fa-location-dot"></i>
                    <span id="selectedLocationText">
                        Belum ada titik lokasi yang dipilih.
                    </span>
                </div>

                <input
                    type="hidden"
                    name="latitude"
                    id="latitude"
                    value="{{ old('latitude') }}"
                >

                <input
                    type="hidden"
                    name="longitude"
                    id="longitude"
                    value="{{ old('longitude') }}"
                >

                <small id="locationError" class="error"></small>
            </div>
        </section>

        {{-- SYARAT DOKUMEN --}}
        <section class="form-section">
            <div class="section-heading">
                <span class="section-icon">
                    <i class="fa-solid fa-file-lines"></i>
                </span>
                <div>
                    <h2>Persyaratan Dokumen</h2>
                    <p>Tentukan dokumen tambahan yang harus disiapkan pelamar.</p>
                </div>
            </div>

            <div class="field" id="fieldDokumen">
                <label for="inputDokumen">Syarat Dokumen Tambahan</label>

                <div class="dokumen-list" id="dokumenList"></div>

                <div class="dokumen-tambah">
                    <input
                        type="text"
                        id="inputDokumen"
                        placeholder="Contoh: SIM A"
                        maxlength="30"
                    >

                    <button type="button" id="btnTambah">
                        <i class="fa-solid fa-plus"></i>
                        Tambah
                    </button>
                </div>

                <small class="error"></small>

                <div id="dokumenAwal" hidden>
                    @foreach (old('dokumen', ['Ijazah', 'SKCK']) as $namaDokumen)
                        <span>{{ $namaDokumen }}</span>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- INFORMASI PENDAFTARAN --}}
        <section class="form-section">
            <div class="section-heading">
                <span class="section-icon">
                    <i class="fa-solid fa-clipboard-list"></i>
                </span>
                <div>
                    <h2>Informasi Pendaftaran</h2>
                    <p>Atur jumlah pelamar, batas waktu, dan gaji pekerjaan.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="kuota">Batas Maksimal Pelamar Kerja <span>*</span></label>
                    <input
                        type="number"
                        id="kuota"
                        name="kuota"
                        min="1"
                        max="1000"
                        step="1"
                        value="{{ old('kuota') }}"
                        placeholder="Contoh: 10"
                        required
                    >
                    <small class="error"></small>
                </div>

                <div class="field">
                    <label for="deadline">Batas Akhir Lamaran <span>*</span></label>
                    <input
                        type="date"
                        id="deadline"
                        name="deadline"
                        min="{{ now()->toDateString() }}"
                        value="{{ old('deadline') }}"
                        required
                    >
                    <small class="error"></small>
                    @error('deadline')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field field-full">
                    <label for="gaji">Rentang Gaji <span>*</span></label>
                    <input
                        type="text"
                        id="gaji"
                        name="gaji"
                        value="{{ old('gaji') }}"
                        placeholder="Contoh: Rp 5.000.000 - Rp 7.000.000"
                        required
                    >
                    <small class="error"></small>
                </div>
            </div>
        </section>

        {{-- STATUS LOWONGAN --}}
        <section class="form-section status-section">
            <div class="status-information">
                <span class="section-icon">
                    <i class="fa-solid fa-toggle-on"></i>
                </span>
                <div>
                    <h2>Status Lowongan</h2>
                    <p>Aktifkan lowongan agar dapat dilihat oleh pencari kerja.</p>
                </div>
            </div>

            <label class="switch">
                <input
                    type="checkbox"
                    id="status"
                    name="status"
                    value="1"
                    @checked(old('status', '1') == '1')
                >
                <span class="slider"></span>
            </label>
        </section>

        {{-- TOMBOL AKSI --}}
        <div class="form-actions">
            <button type="submit" class="btn-pasang">
                <i class="fa-solid fa-paper-plane"></i>
                Pasang Lowongan
            </button>
        </div>

    </form>

    {{-- MODAL PEMILIHAN LOKASI --}}
    <div
        class="location-modal"
        id="locationPickerModal"
        hidden
    >
        <div class="location-modal-content">

            <div class="location-modal-header">
                <div>
                    <h3>Pilih Lokasi Pekerjaan</h3>
                    <p>Klik peta atau geser marker untuk menentukan lokasi.</p>
                </div>

                <button
                    type="button"
                    id="closeLocationPicker"
                    aria-label="Tutup peta"
                >
                    &times;
                </button>
            </div>

            <div class="location-search-row">
                <input
                    type="text"
                    id="locationSearch"
                    placeholder="Cari nama tempat atau alamat..."
                >

                <button type="button" id="searchLocationButton">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Cari
                </button>
            </div>

            <div id="recruiterLocationMap"></div>

            <div class="location-coordinates">
                <div>
                    <small>Latitude</small>
                    <strong id="previewLatitude">-</strong>
                </div>

                <div>
                    <small>Longitude</small>
                    <strong id="previewLongitude">-</strong>
                </div>
            </div>

            <button
                type="button"
                id="useMyLocation"
                class="btn-use-location"
            >
                <i class="fa-solid fa-location-crosshairs"></i>
                Gunakan Lokasi Saya
            </button>

            <button
                type="button"
                id="confirmLocation"
                class="btn-confirm-location"
                disabled
            >
                <i class="fa-solid fa-check"></i>
                Konfirmasi Lokasi
            </button>

        </div>
    </div>

    {{-- MODAL SUKSES --}}
    <div
        class="modal-overlay"
        id="modalSukses"
        @if (!session('success')) hidden @endif
    >
        <div class="modal">
            <div class="ikon-centang">✓</div>

            <h2>Berhasil!</h2>

            <p>{{ session('success') }}</p>

            <button type="button" id="btnOk">OK</button>
        </div>
    </div>

</div>
@endsection

@push('scripts')

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    defer
></script>

<script
    src="{{ asset('js/buat-lowongan.js') }}"
    defer
></script>

@endpush
