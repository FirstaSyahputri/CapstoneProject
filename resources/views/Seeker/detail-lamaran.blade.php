<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobsKuy - Detail Lamaran</title>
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
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-brand-600 text-white flex items-center justify-center"><i class="fa-solid fa-briefcase text-sm"></i></div>
                <span class="text-base font-bold text-slate-900 tracking-tight">JobsKuy</span>
            </div>
            @include('Seeker.bell-notifikasi')
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 lg:px-8 py-6 space-y-4">
        <div class="bg-white rounded-2xl p-6 border border-blue-100 shadow-sm">
            <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Lamaran Saya</p>
            <h1 class="text-xl font-bold text-slate-900 mt-1">{{ $application->jobListing->title }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ $application->jobListing->recruiter->name }}</p>

            <div class="mt-4">
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full border {{ $badge[$application->statusKey()] ?? $badge['pending'] }}">
                    {{ $application->statusLabel() }}
                </span>
            </div>
        </div>

        @if ($application->statusKey() === 'interview')
            <div class="bg-white rounded-2xl p-6 border border-blue-100 shadow-sm">
                <h2 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                    <i class="fa-regular fa-calendar-check text-brand-600"></i> Jadwal Wawancara
                </h2>
                <div class="space-y-2 text-xs">
                    <div class="bg-brand-50 p-3 rounded-xl border border-blue-100">
                        <span class="text-[10px] text-slate-500 block">Tanggal &amp; Waktu</span>
                        <span class="font-bold text-slate-800">
                            {{ $application->interview_date?->format('d M Y') ?? '-' }}
                            {{ $application->interviewTimeRange() ? '('.$application->interviewTimeRange().')' : '' }}
                        </span>
                    </div>
                    <div class="bg-brand-50 p-3 rounded-xl border border-blue-100">
                        <span class="text-[10px] text-slate-500 block">Tempat / Link</span>
                        <span class="font-bold text-slate-800">{{ $application->interview_location ?? '-' }}{{ $application->meeting_type ? ' ('.$application->meeting_type.')' : '' }}</span>
                    </div>
                    <div class="bg-brand-50 p-3 rounded-xl border border-blue-100">
                        <span class="text-[10px] text-slate-500 block">Catatan dari Recruiter</span>
                        <span class="text-slate-700 italic">{{ $application->interview_notes ?? '-' }}</span>
                    </div>
                </div>
            </div>
        @elseif ($application->statusKey() === 'rejected')
            <div class="bg-white rounded-2xl p-6 border border-red-100 shadow-sm text-xs text-slate-600">
                {{ $application->rejection_note ?: 'Terima kasih atas antusiasme dan partisipasi Anda. Tetap semangat!' }}
            </div>
        @elseif ($application->statusKey() === 'accepted')
            <div class="bg-white rounded-2xl p-6 border border-emerald-100 shadow-sm text-xs text-slate-600">
                Selamat, lamaran Anda diterima. Pemilik usaha akan menghubungi Anda.
            </div>
        @endif
    </main>
</body>
</html>
