<?php

namespace App\Notifications;

use App\Models\BalanceWithdrawal;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WithdrawalStatusChanged extends Notification
{
    public function __construct(private readonly BalanceWithdrawal $withdrawal) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $labels = [
            BalanceWithdrawal::STATUS_REJECTED => 'ditolak',
            BalanceWithdrawal::STATUS_PROCESSING => 'sedang diproses',
            BalanceWithdrawal::STATUS_QUEUED => 'dikirim ke antrean Xendit',
            BalanceWithdrawal::STATUS_PROCESSED => 'sedang diproses bank',
            BalanceWithdrawal::STATUS_COMPLETED => 'berhasil diselesaikan',
            BalanceWithdrawal::STATUS_FAILED => 'gagal',
        ];

        $state = $labels[$this->withdrawal->status] ?? $this->withdrawal->status;

        $mail = (new MailMessage)
            ->subject('Status penarikan SampahKita: '.$state)
            ->greeting('Halo, '.$notifiable->name)
            ->line('Permintaan penarikan Rp '.number_format($this->withdrawal->amount, 0, ',', '.').' saat ini '.$state.'.');

        if ($this->withdrawal->failure_reason) {
            $mail->line('Alasan: '.$this->withdrawal->failure_reason);
        }

        return $mail->action('Lihat penarikan', route('withdrawals.index'));
    }
}
