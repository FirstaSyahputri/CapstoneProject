<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | JobsKuy</title>
    <link rel="stylesheet" href="{{ asset('css/color-palette.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="auth-page">
    <header class="auth-header">
        <div class="auth-header__inner">
            <a class="auth-brand" href="{{ route('welcome') }}" aria-label="JobsKuy — halaman awal">
                <img src="{{ asset('images/logo_jobskuy.png') }}" alt="JobsKuy">
            </a>
            @yield('header-link')
        </div>
    </header>
    <main class="auth-shell @yield('shell-class', 'auth-shell--form')">
        @yield('content')
    </main>
</body>
</html>
