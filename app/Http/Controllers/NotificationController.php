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

    public function open(Request $request, string $id)
    {
        // Pencarian hanya di notifikasi milik user yang login:
        // notifikasi pelamar lain menghasilkan 404.
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('notifikasi.index'));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
