<?php

namespace App\Notifications;

use App\Models\WasteTransaction;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WasteTransactionStatusChanged extends Notification
{
    public function __construct(private readonly WasteTransaction $transaction) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $approved = $this->transaction->status === 'approved';

        return (new MailMessage)
            ->subject($approved ? 'Setoran sampah Anda disetujui' : 'Setoran sampah Anda ditolak')
            ->greeting('Halo, '.$notifiable->name)
            ->line($approved
                ? 'Setoran sampah Anda telah disetujui dan nilai saldo sudah ditambahkan.'
                : 'Setoran sampah Anda ditolak. '.$this->transaction->rejection_reason)
            ->action('Lihat riwayat setoran', route('dashboard'));
    }
}
