<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyEmailCode extends Notification
{
    use Queueable;

    public function __construct(
        public string $code,
        public int $expiresInMinutes = 10,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode verifikasi akun JobsKuy')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Gunakan kode berikut untuk memverifikasi email akun JobsKuy kamu:')
            ->line('**'.$this->code.'**')
            ->line('Kode berlaku '.$this->expiresInMinutes.' menit dan hanya dapat dipakai sekali.')
            ->line('Abaikan email ini jika kamu tidak merasa mendaftar di JobsKuy.');
    }
}
