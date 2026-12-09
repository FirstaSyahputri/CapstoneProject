<?php

namespace App\Console\Commands;

use App\Support\WebPush;
use Illuminate\Console\Command;

class WebPushKeys extends Command
{
    protected $signature = 'webpush:keys';
    protected $description = 'Buat kunci VAPID untuk web push (salin hasilnya ke .env)';

    public function handle(): int
    {
        $k = WebPush::generateKeys();

        $this->line('Tambahkan 3 baris ini ke file .env:');
        $this->newLine();
        $this->line('VAPID_PUBLIC_KEY='.$k['public']);
        $this->line('VAPID_PRIVATE_KEY='.$k['private']);
        $this->line('VAPID_SUBJECT=mailto:admin@jobskuy.test');
        $this->newLine();
        $this->warn('Setelah itu jalankan: php artisan config:clear');

        return self::SUCCESS;
    }
}
