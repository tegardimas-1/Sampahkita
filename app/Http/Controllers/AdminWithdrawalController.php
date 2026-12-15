<?php

namespace App\Http\Controllers;

use App\Models\BalanceWithdrawal;
use App\Models\BalanceEntry;
use App\Models\User;
use App\Services\BalanceLedgerService;
use App\Services\XenditPayoutException;
use App\Services\XenditPayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Notifications\WithdrawalStatusChanged;
use App\Services\ExternalMessagingService;

class AdminWithdrawalController extends Controller
{
    public function index(): View
    {
        return view('admin.withdrawals.index', [
            'withdrawals' => BalanceWithdrawal::with('user')->latest()->paginate(15),
            'pendingCount' => BalanceWithdrawal::where('status', BalanceWithdrawal::STATUS_PENDING)->count(),
        ]);
    }

    public function approve(
        BalanceWithdrawal $withdrawal,
        XenditPayoutService $payoutService,
        BalanceLedgerService $ledger,
    ): RedirectResponse
    {
        if (! config('services.xendit.secret_key')) {
            return back()->withErrors([
                'payout' => 'XENDIT_SECRET_KEY belum dikonfigurasi. Permintaan tetap menunggu dan saldo belum dicairkan.',
            ]);
        }

        DB::transaction(function () use ($withdrawal): void {
            $locked = BalanceWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === BalanceWithdrawal::STATUS_PENDING) {
                $locked->update([
                    'status' => BalanceWithdrawal::STATUS_PROCESSING,
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                ]);
            } elseif ($locked->status !== BalanceWithdrawal::STATUS_PROCESSING) {
                abort(409, 'Permintaan penarikan ini sudah diproses.');
            }
        });

        $withdrawal->refresh();

        try {
            $payout = $payoutService->createPayout($withdrawal);
        } catch (XenditPayoutException $exception) {
            if ($exception->definitiveFailure) {
                $this->failAndRefund($withdrawal, $exception->getMessage(), $ledger);
            }

            return back()->withErrors(['payout' => $exception->getMessage()]);
        }

        DB::transaction(function () use ($withdrawal, $payout, $ledger): void {
            $locked = BalanceWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== BalanceWithdrawal::STATUS_PROCESSING) {
                return;
            }

            $locked->update([
                'status' => $payout['status'],
                'payout_reference' => $payout['reference_id'],
                'failure_reason' => $payout['status'] === BalanceWithdrawal::STATUS_FAILED
                    ? 'Xendit melaporkan payout gagal.'
                    : null,
                'completed_at' => $payout['status'] === BalanceWithdrawal::STATUS_COMPLETED ? now() : null,
            ]);

            if ($payout['status'] === BalanceWithdrawal::STATUS_FAILED) {
                $ledger->credit(
                    $locked->user,
                    $locked->reservedAmount(),
                    BalanceEntry::TYPE_REFUND,
                    'Pengembalian saldo penarikan '.$locked->id.' yang gagal',
                    $locked,
                    auth()->user(),
                );
            }
        });
        $withdrawal->refresh();
        $withdrawal->user->notify(new WithdrawalStatusChanged($withdrawal));

        return redirect()->route('admin.withdrawals.index')->with(
            'status',
            'Payout berhasil dikirim ke Xendit dengan status '.$payout['status'].'.'
        );
    }

    public function reject(
        BalanceWithdrawal $withdrawal,
        BalanceLedgerService $ledger,
        ExternalMessagingService $messaging,
    ): RedirectResponse
    {
        DB::transaction(function () use ($withdrawal, $ledger): void {
            $locked = BalanceWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== BalanceWithdrawal::STATUS_PENDING) {
                abort(409, 'Hanya permintaan yang menunggu yang dapat ditolak.');
            }

            $locked->update([
                'status' => BalanceWithdrawal::STATUS_REJECTED,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
            $ledger->credit(
                $locked->user,
                $locked->reservedAmount(),
                BalanceEntry::TYPE_REFUND,
                'Pengembalian saldo penarikan '.$locked->id.' yang ditolak',
                $locked,
                auth()->user(),
            );
        });

        $withdrawal->refresh();
        $withdrawal->user->notify(new WithdrawalStatusChanged($withdrawal));
        $messaging->sendStatusToUser($withdrawal->user, 'Permintaan penarikan SampahKita ditolak dan saldo dikembalikan.');

        return redirect()->route('admin.withdrawals.index')->with(
            'status',
            'Permintaan penarikan ditolak dan saldo nasabah dikembalikan.'
        );
    }

    public function reconcile(
        BalanceWithdrawal $withdrawal,
        string $status,
        BalanceLedgerService $ledger,
    ): RedirectResponse
    {
        abort_unless(in_array($status, [
            BalanceWithdrawal::STATUS_PROCESSED,
            BalanceWithdrawal::STATUS_COMPLETED,
            BalanceWithdrawal::STATUS_FAILED,
        ], true), 404);

        DB::transaction(function () use ($withdrawal, $status, $ledger): void {
            $locked = BalanceWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [
                BalanceWithdrawal::STATUS_QUEUED,
                BalanceWithdrawal::STATUS_PROCESSED,
            ], true)) {
                abort(409, 'Hanya payout yang sudah dikirim ke Xendit yang dapat diperbarui.');
            }

            if ($status === BalanceWithdrawal::STATUS_PROCESSED && $locked->status !== BalanceWithdrawal::STATUS_QUEUED) {
                abort(409, 'Status payout tidak dapat dikembalikan.');
            }

            $locked->update([
                'status' => $status,
                'failure_reason' => $status === BalanceWithdrawal::STATUS_FAILED
                    ? 'Payout ditandai gagal oleh admin setelah dikonfirmasi di dashboard Xendit.'
                    : null,
                'completed_at' => $status === BalanceWithdrawal::STATUS_COMPLETED ? now() : null,
            ]);

            if ($status === BalanceWithdrawal::STATUS_FAILED) {
                $ledger->credit(
                    $locked->user,
                    $locked->reservedAmount(),
                    BalanceEntry::TYPE_REFUND,
                    'Pengembalian saldo penarikan '.$locked->id.' yang gagal',
                    $locked,
                    auth()->user(),
                );
            }
        });

        $withdrawal->refresh();
        $withdrawal->user->notify(new WithdrawalStatusChanged($withdrawal));

        return redirect()->route('admin.withdrawals.index')->with(
            'status',
            $status === BalanceWithdrawal::STATUS_FAILED
                ? 'Payout ditandai gagal dan saldo dikembalikan ke nasabah.'
                : 'Status payout berhasil diperbarui.'
        );
    }

    private function failAndRefund(
        BalanceWithdrawal $withdrawal,
        string $reason,
        BalanceLedgerService $ledger,
    ): void
    {
        DB::transaction(function () use ($withdrawal, $reason, $ledger): void {
            $locked = BalanceWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== BalanceWithdrawal::STATUS_PROCESSING) {
                return;
            }

            $locked->update([
                'status' => BalanceWithdrawal::STATUS_FAILED,
                'failure_reason' => $reason,
            ]);
            $ledger->credit(
                $locked->user,
                $locked->reservedAmount(),
                BalanceEntry::TYPE_REFUND,
                'Pengembalian saldo penarikan '.$locked->id.' yang gagal',
                $locked,
                auth()->user(),
            );
        });

        $withdrawal->refresh();
        $withdrawal->user->notify(new WithdrawalStatusChanged($withdrawal));
    }
}
