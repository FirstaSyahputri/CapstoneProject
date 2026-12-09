<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->latest()->get();

        // no-store: tombol Back/Forward browser selalu memuat ulang, bukan menampilkan salinan lama
        // (agar penanda "belum dibaca" langsung hilang setelah notifikasi dibuka).
        return response()
            ->view('Seeker.notifikasi', compact('notifications'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /** Dipanggil berkala oleh browser (polling) untuk memperbarui badge lonceng. */
    public function jumlah(Request $request)
    {
        $user = $request->user();

        return response()
            ->json([
                'unread' => $user->unreadNotifications()->count(),
                'latest' => optional($user->notifications()->latest()->first())->id,
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function open(Request $request, string $id)
    {
        // Pencarian hanya di notifikasi milik user yang login:
        // notifikasi pelamar lain menghasilkan 404.
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? route('notifikasi.index');

        // Sertakan id notifikasi agar halaman detail menampilkan isi notifikasi ini (bukan jadwal terbaru).
        return redirect($url.(str_contains($url, '?') ? '&' : '?').'n='.$notification->id);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}