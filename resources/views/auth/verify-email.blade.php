@extends('auth.layout')

@section('title', 'Verifikasi email')

@section('header-link')
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="auth-text-link" type="submit">Keluar</button>
    </form>
@endsection

@section('content')
    <section class="auth-card" aria-labelledby="verify-heading">
        <h1 id="verify-heading">Verifikasi email</h1>
        <p class="auth-help">
            Kami mengirim kode 6 angka ke <strong>{{ $email }}</strong>. Masukkan kode tersebut untuk mengaktifkan akunmu.
        </p>

        @if (session('status'))
            <p class="auth-notice" role="status">{{ session('status') }}</p>
        @endif

        @if ($previewCode)
            <p class="auth-notice" role="note" data-verification-code="{{ $previewCode }}">
                Mode lokal: kode verifikasi <strong>{{ $previewCode }}</strong>. Kode ini tidak ditampilkan di server produksi.
            </p>
        @endif

        <form class="auth-form" method="POST" action="{{ route('verification.verify') }}" novalidate>
            @csrf
            <div class="auth-field">
                <label for="code">Kode verifikasi</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required
                    @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                @error('code')
                    <p id="code-error" class="auth-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button class="auth-submit" type="submit">Verifikasi</button>
        </form>

        <form class="auth-form" method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="auth-role-link" type="submit">Kirim ulang kode</button>
        </form>
    </section>
@endsection
