<?php

namespace App\Console\Commands;

use App\Models\PushSubscription;
use App\Models\User;
use App\Support\WebPush;
use Illuminate\Console\Command;

class WebPushTest extends Command
{
    protected $signature = 'webpush:test {user : id user pelamar}';
    protected $description = 'Kirim satu ketukan web push uji ke semua perangkat seorang user';

    public function handle(): int
    {
        if (! WebPush::configured()) {
            $this->error('Kunci VAPID belum ada. Jalankan php artisan webpush:keys lalu isi .env.');
            return self::FAILURE;
        }

        $user = User::findOrFail($this->argument('user'));
        $n = PushSubscription::where('user_id', $user->id)->count();
        $this->info("Perangkat terdaftar: {$n}");

        $ok = WebPush::sendTo($user);
        $this->info("Berhasil dikirim: {$ok}");
        if ($n > 0 && $ok === 0) {
            $this->warn('Semua gagal. Lihat storage/logs/laravel.log untuk alasannya.');
        }

        return self::SUCCESS;
    }
}
