
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'JobsKuy - Pelamar')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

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
        href="{{ asset('css/seeker.css') }}"
    >

    @stack('styles')
</head>

<body>

<header class="seeker-header">

    <div class="seeker-header-inner">

        <a href="{{ route('seeker.home') }}" class="seeker-brand">
            <img
                src="{{ asset('images/logo_jobskuy.png') }}"
                alt="JobsKuy"
            >
            <span>JobsKuy</span>
        </a>

        <nav class="seeker-nav">
            <a href="{{ route('seeker.home') }}">Beranda</a>

            <a href="{{ route('seeker.map') }}">Peta Lowongan</a>
        </nav>

        <div class="seeker-header-actions">
            <i class="fa-regular fa-bell"></i>
            <i class="fa-regular fa-user"></i>
        </div>

    </div>

</header>

<main class="seeker-main">
    @yield('content')
</main>

@stack('scripts')

</body>
</html>
