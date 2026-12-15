<?php

namespace App\Services;

use App\Models\BalanceWithdrawal;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class XenditPayoutService
{
    public function getPayout(BalanceWithdrawal $withdrawal): ?array
    {
        $secretKey = config('services.xendit.secret_key');
        if (! is_string($secretKey) || $secretKey === '' || str_starts_with($secretKey, 'xnd_public_')) {
            return null;
        }

        $reference = $withdrawal->payout_reference ?: $withdrawal->idempotency_key;
        $baseUrl = rtrim((string) config('services.xendit.base_url'), '/');
        $response = Http::withBasicAuth($secretKey, '')
            ->acceptJson()
            ->timeout(20)
            ->get($baseUrl.'/v2/payouts/'.$reference);

        if (! $response->successful()) {
            return null;
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            return null;
        }

        $providerStatus = strtoupper((string) ($payload['status'] ?? ''));
        $status = match ($providerStatus) {
            'ACCEPTED', 'PENDING_COMPLIANCE_ASSESSMENT' => BalanceWithdrawal::STATUS_QUEUED,
            'REQUESTED' => BalanceWithdrawal::STATUS_PROCESSED,
            'SUCCEEDED' => BalanceWithdrawal::STATUS_COMPLETED,
            'FAILED', 'COMPLIANCE_REJECTED', 'CANCELLED', 'REVERSED' => BalanceWithdrawal::STATUS_FAILED,
            default => null,
        };

        return $status ? ['status' => $status] : null;
    }
    /**
     * @return array{status: string, reference_id: string}
     */
    public function createPayout(BalanceWithdrawal $withdrawal): array
    {
        $secretKey = config('services.xendit.secret_key');

        if (! is_string($secretKey) || trim($secretKey) === '') {
            throw new XenditPayoutException('API key Xendit belum dikonfigurasi.', true);
        }

        if (str_starts_with($secretKey, 'xnd_public_')) {
            throw new XenditPayoutException(
                'XENDIT_SECRET_KEY adalah public key. Gunakan Secret API Key Development/Live yang memiliki izin Write untuk money-out.',
                true
            );
        }

        $baseUrl = rtrim((string) config('services.xendit.base_url'), '/');

        try {
            $response = Http::withBasicAuth($secretKey, '')
                ->acceptJson()
                ->asJson()
                ->withHeaders(['Idempotency-key' => $withdrawal->idempotency_key])
                ->timeout(20)
                ->post($baseUrl.'/v2/payouts', [
                    'reference_id' => $withdrawal->idempotency_key,
                    'currency' => 'IDR',
                    'channel_code' => 'ID_'.strtoupper($withdrawal->beneficiary_bank),
                    'channel_properties' => [
                        'account_holder_name' => $withdrawal->beneficiary_name,
                        'account_number' => $withdrawal->beneficiary_account,
                    ],
                    'amount' => $withdrawal->amount,
                    'description' => 'SampahKita WD '.$withdrawal->id,
                ]);
        } catch (ConnectionException) {
            throw new XenditPayoutException(
                'Koneksi ke Xendit tidak pasti. Permintaan tetap ditahan dan dapat dicoba ulang dengan aman.',
                false
            );
        }

        if (! $response->successful()) {
            $definitiveFailure = $response->status() >= 400
                && $response->status() < 500
                && ! in_array($response->status(), [408, 409, 429], true);

            throw new XenditPayoutException(
                'Xendit menolak atau belum dapat mengonfirmasi permintaan payout (HTTP '.$response->status().').',
                $definitiveFailure
            );
        }

        $payout = $response->json();
        $providerStatus = is_array($payout) ? ($payout['status'] ?? null) : null;
        $referenceId = is_array($payout) ? ($payout['id'] ?? null) : null;

        if (! is_string($providerStatus) || ! is_string($referenceId) || $referenceId === '') {
            throw new XenditPayoutException(
                'Respons Xendit belum dapat dipastikan. Saldo tetap ditahan; ulangi proses dengan aman.',
                false
            );
        }

        $status = match (strtoupper($providerStatus)) {
            'ACCEPTED', 'PENDING_COMPLIANCE_ASSESSMENT' => BalanceWithdrawal::STATUS_QUEUED,
            'REQUESTED' => BalanceWithdrawal::STATUS_PROCESSED,
            'SUCCEEDED' => BalanceWithdrawal::STATUS_COMPLETED,
            'FAILED', 'COMPLIANCE_REJECTED', 'CANCELLED', 'REVERSED' => BalanceWithdrawal::STATUS_FAILED,
            default => null,
        };

        if ($status === null) {
            throw new XenditPayoutException(
                'Xendit mengembalikan status payout yang belum dikenali. Saldo tetap ditahan; verifikasi status di dashboard Xendit.',
                false
            );
        }

        return [
            'status' => $status,
            'reference_id' => $referenceId,
        ];
    }
}
