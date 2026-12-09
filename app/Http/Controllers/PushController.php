<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use Illuminate\Http\Request;

class PushController extends Controller
{
    /** Simpan langganan push dari browser pelamar yang baru memberi izin. */
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint'    => ['required', 'url', 'max:2000'],
            'keys.p256dh' => ['nullable', 'string', 'max:255'],
            'keys.auth'   => ['nullable', 'string', 'max:255'],
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $data['endpoint'])],
            [
                'user_id'  => $request->user()->id,
                'endpoint' => $data['endpoint'],
                'p256dh'   => $data['keys']['p256dh'] ?? null,
                'auth'     => $data['keys']['auth'] ?? null,
            ]
        );

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request)
    {
        $endpoint = (string) $request->input('endpoint');

        PushSubscription::where('user_id', $request->user()->id)
            ->where('endpoint_hash', hash('sha256', $endpoint))
            ->delete();

        return response()->json(['ok' => true]);
    }

    /** Dibaca service worker saat ada ketukan push: isi notifikasi belum dibaca yang terbaru. */
    public function terbaru(Request $request)
    {
        $n = $request->user()->unreadNotifications()->latest()->first();

        return response()
            ->json([
                'title' => 'JobsKuy',
                'body'  => $n->data['message'] ?? 'Ada kabar baru tentang lamaran Anda.',
                'url'   => $n ? route('notifikasi.open', $n->id, false) : route('notifikasi.index', [], false),
                'tag'   => $n->id ?? 'jobskuy',
            ])
            ->header('Cache-Control', 'no-store');
    }
}
