@extends('auth.layout')

@section('title', $isRegistration ? 'Daftar' : 'Masuk')

@section('header-link')
    <a class="auth-text-link" href="{{ route('roles.choose') }}">Ganti peran</a>
@endsection

@section('content')
    @php
        $oldName = old('name');
        $oldEmail = old('email');
        $oldPhone = old('phone');
        $oldAddress = old('address');
        $oldCompany = old('company_name');
    @endphp

    <section class="auth-card" aria-labelledby="form-heading">
        <p class="auth-badge">{{ $role->label() }}</p>
        <h1 id="form-heading">{{ $isRegistration ? 'Buat akun baru' : 'Masuk ke JobsKuy' }}</h1>
        <p class="auth-help">
            {{ $isRegistration ? 'Isi data berikut untuk membuat akunmu.' : 'Masukkan email dan kata sandi akunmu.' }}
        </p>

        @if (session('status'))
            <p class="auth-notice" role="status">{{ session('status') }}</p>
        @endif

        @error('role')
            <p class="auth-error" role="alert">{{ $message }}</p>
        @enderror

        <form class="auth-form" method="POST" action="{{ route($isRegistration ? 'register' : 'login', ['role' => $role->value]) }}" novalidate>
            @csrf
            <input type="hidden" name="role" value="{{ $role->value }}">

            @if ($isRegistration)
                <div class="auth-field">
                    <label for="name">Nama lengkap</label>
                    <input id="name" name="name" type="text" value="{{ is_string($oldName) ? $oldName : '' }}" autocomplete="name" maxlength="255" required
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')
                        <p id="name-error" class="auth-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="auth-field">
                    <label for="phone">Nomor telepon</label>
                    <input id="phone" name="phone" type="tel" value="{{ is_string($oldPhone) ? $oldPhone : '' }}" autocomplete="tel" inputmode="tel" maxlength="20" placeholder="081234567890" required
                        @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                    @error('phone')
                        <p id="phone-error" class="auth-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="auth-field">
                    <label for="address">Alamat</label>
                    <input id="address" name="address" type="text" value="{{ is_string($oldAddress) ? $oldAddress : '' }}" autocomplete="street-address" maxlength="255" placeholder="Jl. Contoh No. 1, Kota" required
                        @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>
                    @error('address')
                        <p id="address-error" class="auth-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                @if ($role === \App\Enums\UserRole::Recruiter)
                    <div class="auth-field">
                        <label for="company_name">Nama perusahaan</label>
                        <input id="company_name" name="company_name" type="text" value="{{ is_string($oldCompany) ? $oldCompany : '' }}" autocomplete="organization" maxlength="150" required
                            @error('company_name') aria-invalid="true" aria-describedby="company-name-error" @enderror>
                        @error('company_name')
                            <p id="company-name-error" class="auth-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            @endif

            <div class="auth-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ is_string($oldEmail) ? $oldEmail : '' }}" autocomplete="username" maxlength="254" required
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')
                    <p id="email-error" class="auth-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="auth-field">
                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="{{ $isRegistration ? 'new-password' : 'current-password' }}" required
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password')
                    <p id="password-error" class="auth-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            @if ($isRegistration)
                <div class="auth-field">
                    <label for="password_confirmation">Ulangi kata sandi</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>
            @endif

            <button class="auth-submit" type="submit">{{ $isRegistration ? 'Daftar' : 'Masuk' }}</button>
        </form>

        <p class="auth-footer">
            @if ($isRegistration)
                Sudah punya akun? <a href="{{ route('login', ['role' => $role->value]) }}">Masuk</a>
            @else
                Belum punya akun? <a href="{{ route('register', ['role' => $role->value]) }}">Daftar</a>
            @endif
        </p>
    </section>
@endsection
