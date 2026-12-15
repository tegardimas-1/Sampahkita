<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountStatusChanged extends Notification
{
    public function __construct(private readonly string $status) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $approved = $this->status === User::ACCOUNT_APPROVED;

        return (new MailMessage)
            ->subject($approved ? 'Akun SampahKita Anda disetujui' : 'Status akun SampahKita Anda diperbarui')
            ->greeting('Halo, '.$notifiable->name)
            ->line($approved
                ? 'Akun Anda telah disetujui dan sekarang dapat digunakan untuk setoran serta penarikan saldo.'
                : 'Pendaftaran atau status akun Anda saat ini tidak aktif. Silakan hubungi admin SampahKita.')
            ->action($approved ? 'Masuk ke SampahKita' : 'Hubungi admin', route('login'));
    }
}
