<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OtpCodeNotification extends Notification
{
    public function __construct(private readonly string $code, private readonly string $purpose) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = match ($this->purpose) {
            'admin-2fa' => 'Kode verifikasi login admin',
            'withdrawal' => 'Kode konfirmasi penarikan',
            default => 'Kode verifikasi SampahKita',
        };

        return (new MailMessage)
            ->subject($title)
            ->greeting('Halo, '.$notifiable->name)
            ->line('Kode Anda: '.$this->code)
            ->line('Kode berlaku selama 10 menit dan hanya dapat digunakan sekali.');
    }
}
