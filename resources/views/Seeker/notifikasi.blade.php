<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobsKuy - Notifikasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { 50: '#F0F7FF', 100: '#E0F2FE', 500: '#3B82F6', 600: '#2563EB', 700: '#1D4ED8' }
                    },
                    fontFamily: { sans: ['Inter', 'sans-serif'] }
                }
            }
        }
    </script>
</head>
<body class="bg-brand-50 text-slate-800 font-sans antialiased min-h-screen">

    @php
        $badge = [
            'pending'   => 'bg-blue-50 text-brand-600 border-blue-200',
            'interview' => 'bg-amber-50 text-amber-600 border-amber-200',
            'accepted'  => 'bg-emerald-50 text-emerald-600 border-emerald-200',
            'rejected'  => 'bg-red-50 text-red-600 border-red-200',
        ];
    @endphp

    <header class="bg-white border-b border-blue-100 sticky top-0 z-40 px-4 lg:px-8 py-3 shadow-sm">
        <div class="max-w-3xl mx-auto flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ url()->previous() }}" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition"><i class="fa-solid fa-arrow-left"></i></a>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-brand-600 text-white flex items-center justify-center"><i class="fa-solid fa-briefcase text-sm"></i></div>
                    <span class="text-base font-bold text-slate-900 tracking-tight">JobsKuy</span>
                </div>
            </div>

            @if ($notifications->whereNull('read_at')->count())
                <form method="POST" action="{{ route('notifikasi.readAll') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Tandai semua dibaca</button>
                </form>
            @endif
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 lg:px-8 py-6">
        <h1 class="text-xl font-bold text-slate-900 mb-4">Notifikasi</h1>

        <div class="space-y-3">
            @forelse ($notifications as $n)
                <a href="{{ route('notifikasi.open', $n->id) }}"
                   class="block bg-white rounded-2xl p-4 border shadow-sm hover:shadow-md transition
                          {{ $n->read_at ? 'border-blue-100' : 'border-brand-500' }}">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0
                                    {{ $n->read_at ? 'bg-slate-100 text-slate-400' : 'bg-brand-50 text-brand-600' }}">
                            <i class="fa-regular fa-bell"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm {{ $n->read_at ? 'text-slate-600' : 'font-semibold text-slate-900' }}">
                                {{ $n->data['message'] ?? 'Status lamaran berubah' }}
                            </p>
                            <div class="flex items-center gap-2 mt-1.5">
                                <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full border {{ $badge[$n->data['status'] ?? ''] ?? $badge['pending'] }}">
                                    {{ $n->data['status_label'] ?? '' }}
                                </span>
                                <span class="text-[11px] text-slate-400">{{ $n->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                        @unless ($n->read_at)
                            <span class="w-2 h-2 rounded-full bg-brand-600 mt-2"></span>
                        @endunless
                    </div>
                </a>
            @empty
                <div class="text-center py-16">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-white border border-blue-100 text-slate-400 flex items-center justify-center text-xl mb-3">
                        <i class="fa-regular fa-bell-slash"></i>
                    </div>
                    <p class="text-sm font-semibold text-slate-700">Belum ada notifikasi</p>
                    <p class="text-xs text-slate-500 mt-1">Kabar status lamaran Anda akan muncul di sini.</p>
                </div>
            @endforelse
        </div>
    </main>
</body>
</html>
