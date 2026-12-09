<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Notifications\VerifyEmailCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    private const CODE_LIFETIME_MINUTES = 10;

    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $role = UserRole::tryFrom((string) $user->role);

        if ($user->hasVerifiedEmail()) {
            return to_route($role?->homeRoute() ?? 'welcome');
        }

        return view('auth.verify-email', [
            'email' => $user->email,
            'previewCode' => app()->environment('local')
                ? Cache::get('email-verification-preview:'.$user->getKey())
                : null,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.digits' => 'Kode verifikasi terdiri dari 6 angka.',
        ]);

        $user = $request->user();
        $role = UserRole::from($user->role);

        if (! $user->verifyEmailCode($request->string('code')->toString())) {
            throw ValidationException::withMessages([
                'code' => 'Kode verifikasi salah atau sudah kedaluwarsa.',
            ]);
        }

        $request->session()->forget('verification_preview_code');
        Cache::forget('email-verification-preview:'.$user->getKey());

        return to_route($role->homeRoute())
            ->with('status', 'Email berhasil diverifikasi.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return to_route(UserRole::from($user->role)->homeRoute());
        }

        $code = $user->issueEmailVerificationCode();
        $user->notify(new VerifyEmailCode($code, self::CODE_LIFETIME_MINUTES));

        return back()->with('status', 'Kode verifikasi baru sudah dikirim ke emailmu.');
    }
}
