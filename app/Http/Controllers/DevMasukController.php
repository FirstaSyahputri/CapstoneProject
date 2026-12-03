<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * SEMENTARA, khusus APP_ENV=local: halaman "login simulasi" supaya pengujian
 * tidak perlu mengetik id di alamat browser. HAPUS setelah login asli (US-02) tersedia.
 */
class DevMasukController extends Controller
{
    public function index(Request $request)
    {
        $users = User::where('email', 'like', '%@jobskuy.test')->orderBy('id')->get();
        $me = $request->user();

        $lamaran = collect();
        if ($me && $me->role === 'recruiter') {
            $lamaran = Application::with(['applicant', 'jobListing'])
                ->whereHas('jobListing', fn ($q) => $q->where('recruiter_id', $me->id))
                ->orderBy('id')
                ->get();
        }

        return view('dev.masuk', compact('users', 'me', 'lamaran'));
    }
}
