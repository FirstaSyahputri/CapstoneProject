<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\VerifyEmailCode;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const VALIDATION_MESSAGES = [
        'role.required' => 'Pilih peran terlebih dahulu.',
        'role.string' => 'Peran yang dipilih tidak valid.',
        'role.in' => 'Peran yang dipilih tidak valid.',
        'name.required' => 'Nama lengkap wajib diisi.',
        'name.string' => 'Masukkan nama lengkap yang valid.',
        'name.max' => 'Nama lengkap maksimal 255 karakter.',
        'phone.required' => 'Nomor telepon wajib diisi.',
        'phone.string' => 'Masukkan nomor telepon yang valid.',
        'phone.regex' => 'Masukkan nomor telepon yang valid, misalnya 081234567890.',
        'phone.max' => 'Nomor telepon maksimal 20 karakter.',
        'address.required' => 'Alamat wajib diisi.',
        'address.string' => 'Masukkan alamat yang valid.',
        'address.min' => 'Alamat minimal 5 karakter.',
        'address.max' => 'Alamat maksimal 255 karakter.',
        'company_name.required' => 'Nama perusahaan wajib diisi untuk Penyedia Kerja.',
        'company_name.string' => 'Masukkan nama perusahaan yang valid.',
        'company_name.max' => 'Nama perusahaan maksimal 150 karakter.',
        'email.required' => 'Email wajib diisi.',
        'email.string' => 'Masukkan alamat email yang valid.',
        'email.email' => 'Masukkan alamat email yang valid.',
        'email.max' => 'Email maksimal 254 karakter.',
        'email.unique' => 'Email sudah terdaftar. Silakan masuk dengan akun tersebut.',
        'password.required' => 'Kata sandi wajib diisi.',
        'password.string' => 'Masukkan kata sandi yang valid.',
        'password.min' => 'Kata sandi minimal 8 karakter.',
        'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
    ];

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => $this->roleRules(),
            'email' => ['bail', 'required', 'string', 'email', 'max:254'],
            'password' => ['bail', 'required', 'string', $this->validateBcryptPassword(...)],
        ], self::VALIDATION_MESSAGES);

        $role = UserRole::from($data['role']);
        $authenticated = Auth::attemptWhen(
            ['email' => $data['email'], 'password' => $data['password']],
            fn (User $user): bool => $user->role === $role->value,
        );

        if (! $authenticated) {
            throw ValidationException::withMessages([
                'email' => 'Email, kata sandi, atau peran tidak sesuai.',
            ])->redirectTo(route('login', ['role' => $role->value]));
        }

        return $this->signedIn($request);
    }

    public function register(Request $request): RedirectResponse
    {
        // Peran dibaca lebih dulu agar kolom nama perusahaan bisa wajib
        // hanya untuk Penyedia Kerja, tetapi semua error tetap dikumpulkan
        // dalam satu kali validasi.
        $requestedRole = UserRole::tryFrom((string) $request->input('role'));

        $data = $request->validate([
            'role' => $this->roleRules(),
            'name' => ['bail', 'required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:254', Rule::unique(User::class)],
            'phone' => ['bail', 'required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s\-().]{6,19}$/'],
            'address' => ['bail', 'required', 'string', 'min:5', 'max:255'],
            'company_name' => [
                'bail',
                Rule::requiredIf($requestedRole === UserRole::Recruiter),
                'nullable',
                'string',
                'max:150',
            ],
            'password' => ['bail', 'required', 'string', 'min:8', 'confirmed', $this->validateBcryptPassword(...)],
        ], self::VALIDATION_MESSAGES);

        $role = UserRole::from($data['role']);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            // Hanya Penyedia Kerja yang boleh menyimpan nama perusahaan.
            'company_name' => $role === UserRole::Recruiter ? $data['company_name'] : null,
            // The model's hashed cast would accept hash-shaped input unchanged.
            'password' => Hash::make($data['password']),
        ]);
        $user->role = $role->value;
        $user->save();

        // US-01: kirim kode verifikasi email sebelum pengguna masuk.
        $user->sendEmailVerificationNotification();

        // US-01: setelah registrasi berhasil, arahkan ke halaman login.
        return to_route('login', ['role' => $role->value])
            ->with('status', 'Akun berhasil dibuat. Silakan masuk.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('welcome');
    }

    private function validateBcryptPassword(string $attribute, string $value, Closure $fail): void
    {
        if (str_contains($value, "\0")) {
            $fail(self::VALIDATION_MESSAGES['password.string']);
        } elseif (strlen($value) > 72) {
            $fail('Kata sandi terlalu panjang.');
        }
    }

    private function roleRules(): array
    {
        return ['bail', 'required', 'string', Rule::in(array_column(UserRole::cases(), 'value'))];
    }

    private function signedIn(Request $request): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        $user = $request->user();

        // US-01: akun harus memverifikasi email sebelum memakai aplikasi.
        if (! $user->hasVerifiedEmail()) {
            if (! $user->hasActiveVerificationCode()) {
                $code = $user->issueEmailVerificationCode();
                $user->notify(new VerifyEmailCode($code, 10));
            }

            return to_route('verification.notice');
        }

        return to_route(UserRole::from($user->role)->homeRoute());
    }

    public function showLogin(Request $request): View|RedirectResponse
    {
        return $this->form($request, isRegistration: false);
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        return $this->form($request, isRegistration: true);
    }

    private function form(Request $request, bool $isRegistration): View|RedirectResponse
    {
        $value = $request->query('role');
        $role = is_string($value) ? UserRole::tryFrom($value) : null;

        if ($role === null) {
            return to_route('roles.choose');
        }

        return view('auth.form', compact('role', 'isRegistration'));
    }
}
