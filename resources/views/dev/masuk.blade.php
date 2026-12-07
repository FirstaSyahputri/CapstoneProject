<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobsKuy - Masuk (Simulasi)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: { extend: {
                colors: { brand: { 50: '#F0F7FF', 100: '#E0F2FE', 500: '#3B82F6', 600: '#2563EB', 700: '#1D4ED8' } },
                fontFamily: { sans: ['Inter', 'sans-serif'] }
            } }
        }
    </script>
</head>
<body class="bg-brand-50 text-slate-800 font-sans antialiased min-h-screen">
    <main class="max-w-2xl mx-auto px-4 py-10 space-y-6">
        <div class="text-center">
            <div class="w-12 h-12 mx-auto rounded-xl bg-brand-600 text-white flex items-center justify-center"><i class="fa-solid fa-briefcase"></i></div>
            <h1 class="text-xl font-bold text-slate-900 mt-3">Masuk ke JobsKuy</h1>
            <p class="text-xs text-slate-500 mt-1">Login simulasi untuk pengujian (hanya mode lokal)</p>
        </div>

        @if ($me)
            <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-4 flex items-center justify-between text-xs">
                <span>Masuk sebagai <b>{{ $me->name }}</b> ({{ $me->role === 'recruiter' ? 'Pemilik usaha' : 'Pelamar' }})</span>
                <a href="/dev-logout" class="text-red-600 font-semibold">Keluar</a>
            </div>
        @endif

        <section class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Pilih akun</h2>
            <div class="space-y-2">
                @forelse ($users as $u)
                    <a href="/dev-login/{{ $u->id }}"
                       class="flex items-center justify-between p-3 rounded-xl border {{ $me && $me->id === $u->id ? 'border-brand-600 bg-brand-50' : 'border-slate-200 hover:bg-brand-50' }}">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $u->name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $u->email }}</p>
                        </div>
                        <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $u->role === 'recruiter' ? 'bg-amber-50 text-amber-600' : 'bg-blue-50 text-brand-600' }}">
                            {{ $u->role === 'recruiter' ? 'Pemilik usaha' : 'Pelamar' }}
                        </span>
                    </a>
                @empty
                    <p class="text-xs text-slate-500">Belum ada akun contoh. Jalankan: <code>php artisan db:seed --class=Us13DemoSeeder</code></p>
                @endforelse
            </div>
        </section>

        @if ($me && $me->role === 'recruiter')
            <section class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-3">Pelamar untuk lowongan Anda</h2>
                <div class="space-y-2">
                    @forelse ($lamaran as $l)
                        <div class="flex items-center justify-between p-3 rounded-xl border border-slate-200">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ $l->applicant->name ?? '-' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $l->jobListing->title ?? '-' }} &middot; Status: {{ $l->status }}</p>
                            </div>
                            <a href="{{ \Illuminate\Support\Facades\Route::has('recruiter.pelamar.show') ? route('recruiter.pelamar.show', $l) : '/profil-pelamar?lamaran='.$l->id }}" class="text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white px-3 py-2 rounded-lg">Proses</a>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada pelamar.</p>
                    @endforelse
                </div>
            </section>
        @elseif ($me)
            <a href="/notifikasi" class="block text-center bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold rounded-xl py-3">
                <i class="fa-regular fa-bell mr-1"></i> Buka Notifikasi
            </a>
        @endif
    </main>
</body>
</html>
