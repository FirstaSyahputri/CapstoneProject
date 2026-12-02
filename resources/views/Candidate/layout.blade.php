
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Candidate | JobsKuy')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >

    <link rel="stylesheet" href="{{ asset('css/color-palette.css') }}">

    <style>
        html, body {
            width: 100%;
            height: 100%;
            margin: 0;
        }

        body {
            overflow: hidden;
            font-family: 'Inter', sans-serif;
            background: var(--color-n-100);
        }

        .candidate-layout {
            display: flex;
            width: 100%;
            height: 100vh;
            overflow: hidden;
        }

        .candidate-sidebar {
            width: 260px;
            min-width: 260px;
            height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 24px 16px 18px;
            background: var(--color-prim-light);
            border-right: 1px solid var(--color-n-300);
        }

        .candidate-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 10px;
            margin-bottom: 24px;
            background: var(--color-prim-pale);
            border-radius: 12px;
        }

        .candidate-avatar {
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border-radius: 50%;
            background: var(--color-white);
            color: var(--color-primary);
        }

        .candidate-profile-name {
            font-size: 13px;
            font-weight: 700;
            color: var(--color-n-900);
            overflow-wrap: anywhere;
        }

        .candidate-profile-role {
            margin-top: 3px;
            font-size: 12px;
            color: var(--color-n-500);
        }

        .candidate-nav {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .candidate-link {
            display: flex;
            align-items: center;
            gap: 13px;
            width: 100%;
            padding: 13px 14px;
            border-radius: 10px;
            color: var(--color-n-700);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: 0.2s;
        }

        .candidate-link i {
            width: 20px;
            text-align: center;
        }

        .candidate-link:hover {
            background: var(--color-prim-pale);
            color: var(--color-primary);
        }

        .candidate-link.active {
            background: var(--color-primary);
            color: var(--color-white);
            font-weight: 600;
        }

        .candidate-sidebar-bottom {
            margin-top: auto;
        }

        .candidate-logout {
            border: none;
            background: transparent;
            cursor: pointer;
            color: var(--color-danger);
        }

        .candidate-footer {
            padding-top: 16px;
            margin-top: 16px;
            border-top: 1px solid var(--color-n-300);
            text-align: center;
            font-size: 11px;
            color: var(--color-n-700);
        }

        .candidate-main {
            flex: 1;
            min-width: 0;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .candidate-header {
            min-height: 88px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 24px;
            margin: 12px 16px 0;
            background: var(--color-primary);
            border-radius: 14px;
            flex-shrink: 0;
        }

        .candidate-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--color-white);
            font-size: 21px;
            font-weight: 700;
        }

        .candidate-logo {
            width: 64px;
            height: 64px;
            object-fit: contain;
        }

        .candidate-role-badge {
            padding: 5px 12px;
            border: 1px solid white;
            border-radius: 50px;
            color: white;
            font-size: 11px;
        }

        .candidate-header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .candidate-notification-button {
            position: relative;
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: white;
            color: var(--color-primary);
            text-decoration: none;
        }

        .candidate-notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border-radius: 20px;
            background: var(--color-danger);
            color: white;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .candidate-content {
            flex: 1;
            min-height: 0;
            padding: 32px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        @media (max-width: 768px) {
            .candidate-sidebar {
                width: 190px;
                min-width: 190px;
                padding: 18px 10px;
            }

            .candidate-header {
                padding: 12px;
            }

            .candidate-content {
                padding: 20px 14px;
            }

            .candidate-logo {
                width: 45px;
                height: 45px;
            }

            .candidate-brand {
                font-size: 17px;
            }
        }

        @media (max-width: 480px) {
            .candidate-sidebar {
                width: 150px;
                min-width: 150px;
                padding: 14px 7px;
            }

            .candidate-link {
                gap: 8px;
                padding: 11px 7px;
                font-size: 11px;
            }

            .candidate-profile {
                gap: 6px;
                padding: 9px 5px;
            }

            .candidate-profile-name {
                font-size: 10px;
            }

            .candidate-profile-role {
                font-size: 9px;
            }

            .candidate-header {
                margin: 8px 8px 0;
            }

            .candidate-role-badge {
                display: none;
            }
        }
    </style>

    @stack('styles')
</head>

<body>

<div class="candidate-layout">

    <aside class="candidate-sidebar">

        <div class="candidate-profile">
            <div class="candidate-avatar">
                <i class="fa-solid fa-user"></i>
            </div>

            <div>
                <div class="candidate-profile-name">
                    {{ auth()->user()->name ?? 'Candidate' }}
                </div>

                <div class="candidate-profile-role">
                    Candidate
                </div>
            </div>
        </div>

        <nav class="candidate-nav">

            <a
                href="{{ route('candidate.notifikasi.index') }}"
                class="candidate-link {{ request()->routeIs('candidate.notifikasi.*') ? 'active' : '' }}"
            >
                <i class="fa-solid fa-bell"></i>
                <span>Notifikasi</span>
            </a>

        </nav>

        <div class="candidate-sidebar-bottom">

            @if (Route::has('logout'))
                <form action="{{ route('logout') }}" method="POST">
                    @csrf

                    <button type="submit" class="candidate-link candidate-logout">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            @endif

        </div>

        <footer class="candidate-footer">
            &copy; {{ date('Y') }} JobsKuy.
        </footer>

    </aside>

    <div class="candidate-main">

        <header class="candidate-header">

            <div class="candidate-brand">

                <img
                    src="{{ asset('images/logo_jobskuy.png') }}"
                    alt="Logo JobsKuy"
                    class="candidate-logo"
                    onerror="this.style.display='none'"
                >

                <span>JobsKuy</span>

                <span class="candidate-role-badge">Candidate</span>

            </div>

            <div class="candidate-header-actions">

                <a
                    href="{{ route('candidate.notifikasi.index') }}"
                    class="candidate-notification-button"
                    title="Notifikasi"
                >
                    <i class="fa-regular fa-bell"></i>

                    @auth
                        @php
                            $unreadTotal = auth()->user()->unreadNotifications()->count();
                        @endphp

                        @if ($unreadTotal > 0)
                            <span class="candidate-notification-count">
                                {{ $unreadTotal }}
                            </span>
                        @endif
                    @endauth

                </a>

            </div>

        </header>

        <main class="candidate-content">
            @yield('content')
        </main>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

@stack('scripts')

</body>
</html>
