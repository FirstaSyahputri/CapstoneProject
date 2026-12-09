
@extends('Seeker.layout')

@section('title', 'JobsKuy - Profil Saya')

@section('content')
<div class="profile-page">
    <div class="profile-heading">
        <h1>Profil Saya</h1>
        <p>Lengkapi informasi dirimu agar penyedia lowongan dapat mengenalmu.</p>
    </div>

    <form action="{{ route('seeker.profile.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="profile-card">
            <h3>Informasi Pribadi</h3>

            <label>Nama Lengkap</label>
            <input type="text" name="name"
                value="{{ old('name', $applicant->name ?? '') }}" required>

            <label>Email</label>
            <input type="email" name="email"
                value="{{ old('email', $applicant->email ?? '') }}">

            <label>Nomor Telepon</label>
            <input type="text" name="phone"
                value="{{ old('phone', $applicant->phone ?? '') }}">

            <label>Domisili</label>
            <input type="text" name="domisili"
                value="{{ old('domisili', $applicant->domisili ?? '') }}">

            <label>Pendidikan Terakhir</label>
            <input type="text" name="pendidikan"
                value="{{ old('pendidikan', $applicant->pendidikan ?? '') }}">

            <label>Keahlian</label>
            <textarea name="skills">{{ old('skills', $applicant->skills ?? '') }}</textarea>

            <label>Deskripsi Diri</label>
            <textarea name="bio">{{ old('bio', $applicant->bio ?? '') }}</textarea>

            <label>Foto Profil</label>
            <input type="file" name="photo" accept="image/*">

            <button type="submit" class="button-primary">
                Simpan Profil
            </button>
        </div>
    </form>
</div>
@endsection
