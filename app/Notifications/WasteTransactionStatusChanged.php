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
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = match ($this->transaction->status) {
            'awaiting_dropoff' => 'Pengajuan setoran Anda disetujui',
            'approved' => 'Hasil timbang dan saldo setoran tersedia',
            default => 'Pengajuan setoran Anda ditolak',
        };

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Halo, '.$notifiable->name)
            ->line($this->message())
            ->action('Lihat riwayat setoran', route('dashboard'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => match ($this->transaction->status) {
                'awaiting_dropoff' => 'Pengajuan disetujui',
                'approved' => 'Penimbangan selesai',
                default => 'Pengajuan ditolak',
            },
            'message' => $this->message(),
            'transaction_id' => $this->transaction->id,
            'status' => $this->transaction->status,
            'weight_kg' => (float) $this->transaction->weight_kg,
            'amount' => $this->transaction->status === 'approved' ? $this->transaction->total_value : null,
        ];
    }

    private function message(): string
    {
        return match ($this->transaction->status) {
            'awaiting_dropoff' => 'Silakan bawa '.$this->transaction->category->name.' ke bank sampah. Petugas akan menimbang dan mencatat berat akhirnya sebelum saldo diperbarui.',
            'approved' => 'Petugas mencatat '.number_format((float) $this->transaction->weight_kg, 2, ',', '.').' kg '.$this->transaction->category->name.'. Saldo bertambah Rp '.number_format($this->transaction->total_value, 0, ',', '.').'.',
            default => 'Setoran '.$this->transaction->category->name.' ditolak. Alasan: '.$this->transaction->rejection_reason,
        };
    }
}
