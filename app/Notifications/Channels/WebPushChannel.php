<?php

namespace App\Notifications\Channels;

use App\Support\WebPush;
use Illuminate\Notifications\Notification;

/** Channel notifikasi: mengetuk semua browser pelamar yang sudah mengizinkan notifikasi. */
class WebPushChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        // Kegagalan push tidak boleh menggagalkan perubahan status lamaran.
        try {
            WebPush::sendTo($notifiable);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
