<?php

namespace App\Services;

use App\Models\BalanceEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BalanceLedgerService
{
    public function credit(
        User $user,
        float $amount,
        string $type,
        string $description,
        ?Model $reference = null,
        ?User $actor = null,
    ): BalanceEntry {
        return $this->record($user, $amount, $type, $description, $reference, $actor, true);
    }

    public function debit(
        User $user,
        float $amount,
        string $type,
        string $description,
        ?Model $reference = null,
        ?User $actor = null,
    ): BalanceEntry {
        return $this->record($user, $amount, $type, $description, $reference, $actor, false);
    }

    private function record(
        User $user,
        float $amount,
        string $type,
        string $description,
        ?Model $reference,
        ?User $actor,
        bool $credit,
    ): BalanceEntry {
        if ($amount <= 0 || ! is_finite($amount)) {
            throw new InvalidArgumentException('Nominal pencatatan saldo harus lebih besar dari nol.');
        }

        if (! DB::transactionLevel()) {
            throw new InvalidArgumentException('Pencatatan saldo harus dilakukan di dalam transaksi database.');
        }

        $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
        $amount = round($amount, 2);

        if ($credit) {
            $lockedUser->increment('balance', $amount);
        } else {
            $lockedUser->decrement('balance', $amount);
        }

        return BalanceEntry::create([
            'user_id' => $lockedUser->id,
            'actor_id' => $actor?->id,
            'entry_type' => $type,
            'amount' => $amount,
            'balance_after' => $lockedUser->fresh()->balance,
            'description' => $description,
            'reference_type' => $reference ? class_basename($reference) : null,
            'reference_id' => $reference?->getKey(),
        ]);
    }
}
