
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'JobsKuy - Pelamar')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >

    <link
        rel="stylesheet"
        href="{{ asset('css/color-palette.css') }}"
    >

    <link
        rel="stylesheet"
        href="{{ asset('css/seeker.css') }}?v=2"
    >

    @stack('styles')
</head>

<body>

<header class="seeker-header">

    <div class="seeker-header-inner">

        <!-- LOGO -->
        <a href="{{ route('seeker.home') }}" class="seeker-brand">

            <img
                src="{{ asset('images/logo_jobskuy.png') }}"
                alt="JobsKuy Logo"
            >

            <span>JobsKuy</span>

        </a>


        <!-- NAVIGATION -->
        <nav class="seeker-nav">

            <a href="{{ route('seeker.home') }}"
               class="{{ request()->routeIs('seeker.home') ? 'active' : '' }}">
                Beranda
            </a>

            <a href="{{ route('seeker.map') }}"
               class="{{ request()->routeIs('seeker.map') ? 'active' : '' }}">
                Peta Lowongan
            </a>

        </nav>


        <!-- HEADER ACTIONS -->
        <div class="seeker-header-actions">

            {{-- US-13: lonceng membuka halaman notifikasi + badge belum dibaca --}}
            @php $unreadNotif = auth()->check() ? auth()->user()->unreadNotifications()->count() : 0; @endphp
            <button type="button" aria-label="Notifikasi" title="Notifikasi"
                    style="position:relative;"
                    onclick="window.location='{{ route('notifikasi.index') }}'">
                <i class="fa-regular fa-bell"></i>
                @if ($unreadNotif > 0)
                    <span style="position:absolute;top:-4px;right:-4px;min-width:18px;height:18px;padding:0 4px;border-radius:9999px;background:#DC2626;color:#fff;font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;">
                        {{ $unreadNotif > 9 ? '9+' : $unreadNotif }}
                    </span>
                @endif
            </button>

            <button type="button" aria-label="Profil">
                <i class="fa-regular fa-user"></i>
            </button>

            @if (Route::has('logout'))
                <form action="{{ route('logout') }}" method="POST" style="display:inline;margin:0;">
                    @csrf
                    <button type="submit" aria-label="Keluar" title="Keluar">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </button>
                </form>
            @endif

        </div>

    </div>

</header>


<!-- MAIN CONTENT -->
<main class="seeker-main">

    @yield('content')

</main>


@stack('scripts')

</body>
</html>
