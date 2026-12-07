<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobsKuy - @yield('title', 'Pencari Kerja')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = { theme: { extend: {
            colors: { brand: { 50: '#F0F7FF', 100: '#E0F2FE', 500: '#3B82F6', 600: '#2563EB', 700: '#1D4ED8' } },
            fontFamily: { sans: ['Inter', 'sans-serif'] } } } }
    </script>
    <style>
        :root { --sk-blue: #4A90E2; --sk-side: #C5E1F5; --sk-bg: #F1F5F9; }
        body { background: var(--sk-bg); }
        .sk-shell { display: flex; gap: 16px; padding: 4px; min-height: 100vh; }
        .sk-side { width: 260px; flex-shrink: 0; background: var(--sk-side); border-radius: 0 0 0 0; padding: 20px 20px 16px; display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh; }
        .sk-profile { background: #fff; border-radius: 16px; padding: 14px; display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
        .sk-avatar { width: 40px; height: 40px; border-radius: 9999px; background: #DBEAFE; color: var(--sk-blue); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .sk-menu a, .sk-menu button { display: flex; align-items: center; gap: 14px; width: 100%; padding: 13px 16px; border-radius: 14px; font-size: 14px; font-weight: 500; color: #1E293B; transition: background .15s; text-align: left; }
        .sk-menu a:hover, .sk-menu button:hover { background: rgba(255,255,255,.55); }
        .sk-menu a.active { background: var(--sk-blue); color: #fff; font-weight: 700; }
        .sk-menu i { width: 18px; text-align: center; }
        .sk-badge { margin-left: auto; background: #EF4444; color: #fff; font-size: 11px; font-weight: 700; border-radius: 9999px; min-width: 20px; height: 20px; padding: 0 6px; display: inline-flex; align-items: center; justify-content: center; }
        .sk-main { flex: 1; min-width: 0; padding-right: 4px; }
        .sk-top { background: var(--sk-blue); border-radius: 20px; padding: 18px 24px; display: flex; align-items: center; justify-content: space-between; color: #fff; }
        .sk-iconbtn { width: 42px; height: 42px; border-radius: 9999px; background: #fff; color: #334155; display: flex; align-items: center; justify-content: center; position: relative; }
        .sk-hamb { width: 42px; height: 42px; border-radius: 12px; border: 1px solid rgba(255,255,255,.6); background: rgba(255,255,255,.15); color: #fff; }
        .sk-pill { font-size: 12px; font-weight: 600; border: 1px solid rgba(255,255,255,.8); border-radius: 9999px; padding: 3px 12px; }
        .sk-card { background: #fff; border-radius: 24px; padding: 28px; max-width: 1100px; margin: 24px auto 0; box-shadow: 0 1px 3px rgba(15,23,42,.06); }
        .sk-overlay { display: none; }
        @media (max-width: 1023px) {
            .sk-shell { display: block; padding: 0; }
            .sk-side { position: fixed; left: 0; top: 0; z-index: 60; transform: translateX(-105%); transition: transform .25s; box-shadow: 0 10px 40px rgba(0,0,0,.2); }
            .sk-side.open { transform: none; }
            .sk-overlay.open { display: block; position: fixed; inset: 0; background: rgba(15,23,42,.4); z-index: 55; }
            .sk-main { padding: 8px; }
            .sk-top { padding: 12px 14px; border-radius: 16px; }
            .sk-card { padding: 18px; margin-top: 14px; border-radius: 20px; }
            .sk-hide-sm { display: none; }
        }
    </style>
    @stack('styles')
</head>
<body class="font-sans antialiased text-slate-800">
@php
    $me = auth()->user();
    $unreadCount = $me ? $me->unreadNotifications()->count() : 0;
    $on = fn ($pattern) => request()->routeIs($pattern) ? 'active' : '';
@endphp

<div class="sk-shell">
    <div class="sk-overlay" id="skOverlay" onclick="skToggle()"></div>

    <aside class="sk-side" id="skSide">
        <div class="sk-profile">
            <div class="sk-avatar"><i class="fa-solid fa-user"></i></div>
            <div class="min-w-0">
                <div class="text-sm font-bold text-slate-900 truncate">{{ $me->name ?? 'Pencari Kerja' }}</div>
                <div class="text-xs text-slate-500">Pencari Kerja</div>
            </div>
        </div>

        <nav class="sk-menu space-y-2">
            <a href="{{ route('seeker.home') }}" class="{{ $on('seeker.home') }}"><i class="fa-solid fa-house"></i> Beranda</a>
            <a href="{{ route('notifikasi.index') }}" class="{{ $on('notifikasi.*') }}">
                <i class="fa-solid fa-bell"></i> Notifikasi
                @if ($unreadCount > 0)<span class="sk-badge">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>@endif
            </a>
        </nav>

        <div class="mt-auto sk-menu">
            @if (Route::has('logout'))
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" style="color:#EF4444"><i class="fa-solid fa-right-from-bracket"></i> Keluar</button>
                </form>
            @else
                <button type="button" disabled style="color:#94A3B8"><i class="fa-solid fa-right-from-bracket"></i> Keluar</button>
            @endif
            <div class="text-center text-[11px] text-slate-500 mt-3 pt-3 border-t border-white/60">&copy; {{ date('Y') }} JobsKuy</div>
        </div>
    </aside>

    <div class="sk-main">
        <header class="sk-top">
            <div class="flex items-center gap-3">
                <button type="button" class="sk-hamb lg:hidden" onclick="skToggle()" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
                <div class="w-10 h-10 rounded-full bg-white/25 flex items-center justify-center"><i class="fa-solid fa-briefcase"></i></div>
                <span class="text-xl font-extrabold tracking-tight">JobsKuy</span>
                <span class="sk-pill sk-hide-sm">Pencari Kerja</span>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('notifikasi.index') }}" class="sk-iconbtn" aria-label="Notifikasi">
                    <i class="fa-regular fa-bell"></i>
                    @if ($unreadCount > 0)<span style="position:absolute;top:9px;right:10px;width:9px;height:9px;border-radius:9999px;background:#EF4444"></span>@endif
                </a>
                <span class="sk-iconbtn"><i class="fa-solid fa-user" style="color:var(--sk-blue)"></i></span>
            </div>
        </header>

        <main class="sk-card">
            @yield('content')
        </main>
    </div>
</div>

<script>
    function skToggle() {
        document.getElementById('skSide').classList.toggle('open');
        document.getElementById('skOverlay').classList.toggle('open');
    }
</script>
@stack('scripts')
</body>
</html>
