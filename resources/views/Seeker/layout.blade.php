
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Seeker | JobsKuy')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link rel="stylesheet" href="{{ asset('css/color-palette.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/seeker.css') }}">

    @stack('styles')
</head>

<body>

<div class="recruiter-layout">

    {{-- SIDEBAR SEEKER --}}
    <aside class="recruiter-sidebar">

        <div class="sidebar-profile">
            <div class="sidebar-avatar">
                <i class="fa-solid fa-user"></i>
            </div>

            <div class="sidebar-profile-info">
                <div class="sidebar-profile-name">
                    {{ auth()->user()->name ?? 'Pelamar' }}
                </div>

                <div class="sidebar-profile-role">
                    Pelamar
                </div>
            </div>
        </div>

        <nav class="sidebar-nav">

            {{-- Dashboard --}}
            <a href="{{ route('seeker.home') }}"
               class="sidebar-link {{ request()->routeIs('seeker.home') ? 'active' : '' }}">
                <i class="fa-solid fa-house"></i>
                <span>Dashboard</span>
            </a>

            {{-- Peta Lowongan --}}
            <a href="{{ route('seeker.map') }}"
               class="sidebar-link {{ request()->routeIs('seeker.map') ? 'active' : '' }}">
                <i class="fa-solid fa-map-location-dot"></i>
                <span>Peta Lowongan</span>
            </a>

            {{-- Lamaran Saya --}}
            <a href="{{ route('seeker.lamaran.index') }}"
               class="sidebar-link {{ request()->routeIs('seeker.lamaran.*') ? 'active' : '' }}">
                <i class="fa-solid fa-file-lines"></i>
                <span>Lamaran Saya</span>
            </a>

            {{-- Pesan Saya --}}
            <a href="{{ url('/seeker/pesan') }}"
               class="sidebar-link {{ request()->is('seeker/pesan*') ? 'active' : '' }}">
                <i class="fa-solid fa-envelope"></i>
                <span>Pesan Saya</span>
            </a>

        </nav>

        <div class="sidebar-bottom">

            @if (Route::has('logout'))
                <form action="{{ route('logout') }}" method="POST">
                    @csrf

                    <button type="submit" class="sidebar-link sidebar-logout">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            @else
                <button type="button"
                        class="sidebar-link sidebar-logout"
                        disabled>
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Keluar</span>
                </button>
            @endif

        </div>

        <footer class="recruiter-footer">
            <span>© {{ date('Y') }} JobsKuy.</span>
        </footer>

    </aside>

    {{-- MAIN SEEKER --}}
    <div class="recruiter-main">

        {{-- HEADER --}}
        <header class="recruiter-header">

            <div class="header-left">

                <button type="button"
                        class="sidebar-toggle"
                        id="sidebarToggle"
                        aria-label="Sembunyikan sidebar"
                        aria-expanded="true"
                        title="Sembunyikan atau tampilkan sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <div class="header-brand">

                    <img src="{{ asset('images/logo_jobskuy.png') }}"
                         alt="Logo JobsKuy"
                         class="header-logo"
                         onerror="this.style.display='none'">

                    <span class="header-brand-name">JobsKuy</span>

                    <span class="header-role-badge">Pelamar</span>

                </div>

            </div>

            <div class="header-actions">

                {{-- NOTIFIKASI --}}
                @auth
                    @php
                        $unreadCount = auth()->user()->unreadNotifications()->count();
                    @endphp

                    <a href="{{ route('seeker.notifications.index') }}"
                       class="header-icon-button"
                       aria-label="Notifikasi"
                       title="Notifikasi"
                       style="position: relative;">

                        <i class="fa-regular fa-bell"></i>

                        @if ($unreadCount > 0)
                            <span class="notification-count">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                        @endif

                    </a>
                @endauth

                {{-- PROFIL --}}
                <a href="{{ route('seeker.profile.index') }}"
                    class="header-profile"
                    aria-label="Profil Saya"
                    title="Profil Saya">
                        <span class="header-avatar">
                            <i class="fa-solid fa-user"></i>
                        </span>
                </a>

            </div>

        </header>

        {{-- KONTEN --}}
        <main class="recruiter-content">
            @yield('content')
        </main>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="{{ asset('js/sidebar.js') }}"></script>

@stack('scripts')
@yield('scripts')

</body>
</html>
