<?php

namespace App\Http\Controllers;

use App\Models\BalanceEntry;
use App\Models\BalanceWithdrawal;
use App\Notifications\WithdrawalStatusChanged;
use App\Services\BalanceLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class XenditWebhookController extends Controller
{
    public function handle(Request $request, BalanceLedgerService $ledger): Response
    {
        $callbackToken = config('services.xendit.callback_token');

        if (! is_string($callbackToken) || $callbackToken === '') {
            return response()->json(['message' => 'Webhook belum dikonfigurasi'], 503);
        }

        $providedToken = (string) $request->header('x-callback-token', '');
        if (! hash_equals($callbackToken, $providedToken)) {
            return response()->json(['message' => 'Token callback tidak valid'], 401);
        }

        $payload = $request->json()->all();
        $reference = $payload['reference_id'] ?? $payload['id'] ?? null;

        if (! is_string($reference) || $reference === '') {
            return response()->json(['message' => 'Referensi payout tidak ditemukan'], 422);
        }

        $withdrawal = BalanceWithdrawal::query()
            ->where('idempotency_key', $reference)
            ->orWhere('payout_reference', $reference)
            ->first();

        if (! $withdrawal) {
            return response()->json(['message' => 'Payout tidak dikenali'], 404);
        }

        $providerStatus = strtoupper((string) ($payload['status'] ?? ''));
        $status = match ($providerStatus) {
            'ACCEPTED', 'PENDING_COMPLIANCE_ASSESSMENT' => BalanceWithdrawal::STATUS_QUEUED,
            'REQUESTED' => BalanceWithdrawal::STATUS_PROCESSED,
            'SUCCEEDED' => BalanceWithdrawal::STATUS_COMPLETED,
            'FAILED', 'COMPLIANCE_REJECTED', 'CANCELLED', 'REVERSED' => BalanceWithdrawal::STATUS_FAILED,
            default => null,
        };

        if ($status === null) {
            return response()->json(['message' => 'Status payout belum dikenali'], 422);
        }

        DB::transaction(function () use ($withdrawal, $status, $payload, $ledger): void {
            $locked = BalanceWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [
                BalanceWithdrawal::STATUS_COMPLETED,
                BalanceWithdrawal::STATUS_FAILED,
                BalanceWithdrawal::STATUS_REJECTED,
            ], true)) {
                return;
            }

            $locked->update([
                'status' => $status,
                'payout_reference' => is_string($payload['id'] ?? null) ? $payload['id'] : $locked->payout_reference,
                'failure_reason' => $status === BalanceWithdrawal::STATUS_FAILED
                    ? 'Xendit melaporkan payout gagal.'
                    : null,
                'completed_at' => $status === BalanceWithdrawal::STATUS_COMPLETED ? now() : null,
            ]);

            if ($status === BalanceWithdrawal::STATUS_FAILED) {
                $ledger->credit(
                    $locked->user,
                    $locked->reservedAmount(),
                    BalanceEntry::TYPE_REFUND,
                    'Pengembalian saldo penarikan '.$locked->id.' berdasarkan webhook Xendit',
                    $locked,
                );
            }

            $locked->user->notify(new WithdrawalStatusChanged($locked->fresh()));
        });

        return response()->json(['message' => 'Webhook diproses']);
    }
}
