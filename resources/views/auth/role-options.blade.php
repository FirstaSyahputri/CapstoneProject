<h2 id="role-heading">Masuk sebagai</h2>
<p class="auth-help">Sudah punya akun? Pilih peran lalu klik Masuk. Akun baru cukup didaftarkan sekali.</p>
<div class="role-options">
    @foreach (\App\Enums\UserRole::cases() as $role)
        <div class="role-option">
            <div class="role-option__text">
                <strong>{{ $role->label() }}</strong>
                <span>{{ $role->description() }}</span>
            </div>
            <div class="role-option__actions">
                <a class="auth-role-link auth-role-link--primary" href="{{ route('login', ['role' => $role->value]) }}" aria-label="Masuk sebagai {{ $role->label() }}">Masuk</a>
                <a class="auth-role-link" href="{{ route('register', ['role' => $role->value]) }}" aria-label="Daftar sebagai {{ $role->label() }}">Daftar</a>
            </div>
        </div>
    @endforeach
</div>
