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
                <span id="notif-badge" data-count="{{ $unreadNotif }}"
                      style="position:absolute;top:-4px;right:-4px;min-width:18px;height:18px;padding:0 4px;border-radius:9999px;background:#DC2626;color:#fff;font-size:10px;font-weight:700;display:{{ $unreadNotif > 0 ? 'flex' : 'none' }};align-items:center;justify-content:center;">{{ $unreadNotif > 9 ? '9+' : $unreadNotif }}</span>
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


@auth
<script>
// US-13: cek notifikasi baru tiap 10 detik (polling), tanpa perlu refresh halaman.
(function () {
    var badge = document.getElementById('notif-badge');
    if (!badge) return;
    var onList = window.location.pathname === '{{ route('notifikasi.index', [], false) }}';
    function tampil(n) {
        badge.dataset.count = n;
        badge.textContent = n > 9 ? '9+' : n;
        badge.style.display = n > 0 ? 'flex' : 'none';
    }
    function cek() {
        if (document.hidden) return;
        fetch('{{ route('notifikasi.jumlah', [], false) }}', { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) return;
                var lama = parseInt(badge.dataset.count || '0', 10);
                tampil(d.unread);
                if (onList && d.latest && d.latest !== window.__ntLatest) {
                    if (window.__ntLatest) { window.location.reload(); }
                    window.__ntLatest = d.latest;
                }
            })
            .catch(function () {});
    }
    fetch('{{ route('notifikasi.jumlah', [], false) }}', { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) { if (d) window.__ntLatest = d.latest; })
        .catch(function () {});
    setInterval(cek, 10000);

    // Penerima siaran: service worker memberi kabar saat ada push masuk -> badge langsung diperbarui.
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', function (e) {
            if (e.data && e.data.type === 'notif-baru') cek();
        });
    }
    document.addEventListener('visibilitychange', cek);
})();
</script>
@endauth
@auth
@if (config('webpush.public_key'))
<div id="push-ajakan" hidden
     style="position:fixed;right:16px;bottom:16px;z-index:60;max-width:340px;background:#fff;border:1px solid #dbe7f5;border-radius:16px;box-shadow:0 8px 24px rgba(15,23,42,.15);padding:14px 16px;font-family:'Inter',sans-serif;">
    <div style="font-size:13px;font-weight:700;color:#0f172a;">Aktifkan notifikasi?</div>
    <div style="font-size:12px;color:#64748b;margin:4px 0 10px;line-height:1.5;">Dapatkan kabar wawancara dan hasil lamaran di perangkat ini, walaupun JobsKuy sedang ditutup.</div>
    <button type="button" id="push-aktifkan" style="border:none;background:#2563eb;color:#fff;font-size:12px;font-weight:600;padding:7px 14px;border-radius:9999px;cursor:pointer;">Aktifkan</button>
    <button type="button" id="push-nanti" style="border:none;background:none;color:#64748b;font-size:12px;font-weight:600;padding:7px 10px;cursor:pointer;">Nanti</button>
</div>
<script>
// US-13: minta izin notifikasi + daftarkan service worker + simpan langganan push.
(function () {
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return;

    var KUNCI = '{{ config('webpush.public_key') }}';
    var CSRF = '{{ csrf_token() }}';
    var ajakan = document.getElementById('push-ajakan');

    function b64ToBytes(b64) {
        var pad = '='.repeat((4 - b64.length % 4) % 4);
        var raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(raw, function (c) { return c.charCodeAt(0); });
    }

    function simpan(sub) {
        return fetch('{{ route('push.subscribe', [], false) }}', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify(sub.toJSON())
        }).then(function (r) {
            if (!r.ok) throw new Error('Server menolak menyimpan langganan (kode ' + r.status + ')');
        });
    }

    function langganan() {
        return navigator.serviceWorker.register('/sw.js').then(function () {
            return navigator.serviceWorker.ready;
        }).then(function (reg) {
            return reg.pushManager.getSubscription().then(function (sub) {
                return sub || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ToBytes(KUNCI) });
            });
        }).then(simpan);
    }

    var perm = Notification.permission;
    if (perm === 'granted') {
        langganan().catch(function (e) { console.error('Push gagal:', e); });   // sudah diizinkan: pastikan langganan tersimpan
    } else if (perm === 'default') {
        var ditunda = false;
        try { ditunda = localStorage.getItem('push-nanti') === '1'; } catch (e) {}
        if (!ditunda) ajakan.hidden = false;
    }

    document.getElementById('push-aktifkan').addEventListener('click', function () {
        Notification.requestPermission().then(function (hasil) {
            ajakan.hidden = true;
            if (hasil === 'granted') {
                langganan().then(function () {
                    alert('Notifikasi aktif di perangkat ini.');
                }).catch(function (e) {
                    console.error('Push gagal:', e);
                    alert('Gagal mengaktifkan notifikasi: ' + (e && e.message ? e.message : e));
                });
            } else {
                alert('Izin notifikasi tidak diberikan (' + hasil + ').');
            }
        });
    });
    document.getElementById('push-nanti').addEventListener('click', function () {
        ajakan.hidden = true;
        try { localStorage.setItem('push-nanti', '1'); } catch (e) {}
    });
})();
</script>
@endif
@endauth
@stack('scripts')

</body>
</html>