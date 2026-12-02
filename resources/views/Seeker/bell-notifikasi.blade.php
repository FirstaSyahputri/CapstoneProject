{{-- Ikon lonceng + jumlah notifikasi belum dibaca.
     Pasang di header halaman pelamar dengan: @include('Seeker.bell-notifikasi') --}}
@auth
    @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
    <a href="{{ route('notifikasi.index') }}"
       class="relative p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition"
       aria-label="Notifikasi">
        <i class="fa-regular fa-bell"></i>
        @if ($unread > 0)
            <span class="absolute -top-1 -right-1 bg-red-600 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] px-1 flex items-center justify-center">
                {{ $unread > 9 ? '9+' : $unread }}
            </span>
        @endif
    </a>
@endauth
