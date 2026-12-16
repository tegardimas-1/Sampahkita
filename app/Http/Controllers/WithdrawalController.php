<?php

namespace App\Http\Controllers;

use App\Models\BalanceWithdrawal;
use App\Models\User;
use App\Models\BalanceEntry;
use App\Services\BalanceLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use App\Services\AuditLogService;

class WithdrawalController extends Controller
{
    public function index(Request $request): View
    {
        return view('withdrawals.index', [
            'user' => $request->user(),
            'withdrawals' => $request->user()->balanceWithdrawals()->latest()->paginate(10),
            'minimum' => (int) config('bank-sampah.withdrawal.minimum'),
            'fee' => (int) config('bank-sampah.withdrawal.fee'),
        ]);
    }

    public function store(Request $request, AuditLogService $audit): RedirectResponse
    {
        $minimum = (int) config('bank-sampah.withdrawal.minimum');
        $configuredFee = config('bank-sampah.withdrawal.fee');

        if ($minimum < 1 || ($configuredFee !== null && $configuredFee < 0)) {
            throw new \InvalidArgumentException('Konfigurasi minimum atau biaya penarikan tidak valid.');
        }

        if ($configuredFee === null) {
            throw ValidationException::withMessages([
                'fee' => 'Biaya penarikan belum dikonfigurasi. Hubungi admin.',
            ]);
        }

        $fee = (int) $configuredFee;
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:'.$minimum, 'max:1000000000'],
            'beneficiary_name' => ['required', 'string', 'max:255'],
            'beneficiary_bank' => ['required', 'string', 'in:bca,bni,mandiri'],
            'beneficiary_account' => ['required', 'string', 'regex:/^[0-9]{6,40}$/'],
            'beneficiary_email' => ['nullable', 'email', 'max:255'],
            'withdrawal_pin' => ['nullable', 'digits:6'],
        ]);

        if (is_string($request->user()->withdrawal_pin) && $request->user()->withdrawal_pin !== '') {
            $pinAttemptsKey = 'withdrawal-pin:'.$request->user()->id;

            if (RateLimiter::tooManyAttempts($pinAttemptsKey, 5)) {
                throw ValidationException::withMessages([
                    'withdrawal_pin' => 'Terlalu banyak percobaan PIN. Coba lagi dalam '.RateLimiter::availableIn($pinAttemptsKey).' detik.',
                ]);
            }

            if (! isset($validated['withdrawal_pin'])
                || ! Hash::check($validated['withdrawal_pin'], $request->user()->withdrawal_pin)) {
                RateLimiter::hit($pinAttemptsKey, 900);
                throw ValidationException::withMessages([
                    'withdrawal_pin' => 'PIN penarikan tidak sesuai.',
                ]);
            }

            RateLimiter::clear($pinAttemptsKey);
        }

        $withdrawal = null;
        DB::transaction(function () use ($request, $validated, $fee, &$withdrawal): void {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $reservedAmount = (int) $validated['amount'] + $fee;

            if ((float) $user->balance < $reservedAmount) {
                throw ValidationException::withMessages([
                    'amount' => 'Saldo tidak mencukupi untuk nominal penarikan dan biaya transfer.',
                ]);
            }

            $withdrawal = $user->balanceWithdrawals()->create([
                ...$validated,
                'fee' => $fee,
                'status' => BalanceWithdrawal::STATUS_PENDING,
                'idempotency_key' => (string) Str::uuid(),
            ]);

            app(BalanceLedgerService::class)->debit(
                $user,
                $reservedAmount,
                BalanceEntry::TYPE_WITHDRAWAL,
                'Saldo ditahan untuk permintaan penarikan '.$withdrawal->id,
                $withdrawal,
                $user,
            );
        });

        $audit->record(
            'withdrawal.requested',
            $withdrawal,
            null,
            ['amount' => $withdrawal->amount, 'fee' => $withdrawal->fee, 'status' => 'pending'],
            $request->user(),
            $request,
        );

        return redirect()->route('withdrawals.index')->with(
            'status',
            'Permintaan penarikan berhasil dikirim dan menunggu persetujuan admin.'
        );
    }
}
