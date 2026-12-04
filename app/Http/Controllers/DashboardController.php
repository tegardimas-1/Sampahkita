<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\User;
use App\Models\BalanceWithdrawal;
use App\Models\WasteCategory;
use App\Models\WasteTransaction;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            $chartStart = Carbon::now()->startOfMonth()->subMonths(5);
            $monthlyWeights = WasteTransaction::query()
                ->where('status', 'approved')
                ->where('created_at', '>=', $chartStart)
                ->get(['created_at', 'weight_kg'])
                ->groupBy(fn (WasteTransaction $transaction): string => $transaction->created_at->format('Y-m'))
                ->map(fn ($transactions): float => (float) $transactions->sum('weight_kg'));
            $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $monthlyDepositChart = collect(range(0, 5))
                ->map(function (int $offset) use ($chartStart, $monthNames, $monthlyWeights): array {
                    $month = $chartStart->copy()->addMonths($offset);

                    return [
                        'label' => $monthNames[$month->month - 1],
                        'weight' => $monthlyWeights->get($month->format('Y-m'), 0.0),
                    ];
                });

            return view('dashboard.admin', [
                'memberCount' => User::where('role', User::ROLE_USER)->count(),
                'pendingUserCount' => User::where('role', User::ROLE_USER)
                    ->where('account_status', User::ACCOUNT_PENDING)
                    ->count(),
                'pendingCount' => WasteTransaction::where('status', 'pending')->count(),
                'pendingWithdrawalCount' => BalanceWithdrawal::where('status', BalanceWithdrawal::STATUS_PENDING)->count(),
                'totalWeight' => WasteTransaction::where('status', 'approved')->sum('weight_kg'),
                'monthlyDepositChart' => $monthlyDepositChart,
                'wasteTotals' => WasteCategory::withSum([
                    'transactions as approved_weight' => fn ($query) => $query->where('status', 'approved'),
                ], 'weight_kg')->orderBy('name')->get(),
                'totalSavings' => User::where('role', User::ROLE_USER)->sum('balance'),
                'rtSavings' => User::where('role', User::ROLE_USER)
                    ->select('rt')
                    ->selectRaw('SUM(balance) as total_balance')
                    ->selectRaw('COUNT(*) as member_count')
                    ->groupBy('rt')
                    ->get()
                    ->keyBy(fn (User $member): string => $member->rt ?: 'Belum ditentukan'),
                'rts' => config('bank-sampah.rts', []),
                'transactions' => WasteTransaction::with(['user', 'category'])
                    ->latest()
                    ->limit(10)
                    ->get(),
                'withdrawals' => BalanceWithdrawal::with('user')
                    ->latest()
                    ->limit(6)
                    ->get(),
            ]);
        }

        if ($user->role === User::ROLE_USER) {
            $depositGroupIds = WasteTransaction::where('user_id', $user->id)
                ->whereNotNull('deposit_group_id')
                ->select('deposit_group_id')
                ->groupBy('deposit_group_id')
                ->orderByRaw('MAX(id) DESC')
                ->pluck('deposit_group_id');
            $legacyTransactionIds = WasteTransaction::where('user_id', $user->id)
                ->whereNull('deposit_group_id')
                ->latest()
                ->pluck('id');
            $transactions = WasteTransaction::with('category')
                ->where('user_id', $user->id)
                ->where(function ($query) use ($depositGroupIds, $legacyTransactionIds): void {
                    $query->whereIn('deposit_group_id', $depositGroupIds)
                        ->orWhereIn('id', $legacyTransactionIds);
                })
                ->latest()
                ->get();
            $depositGroups = $transactions
                ->groupBy(fn (WasteTransaction $transaction): string => $transaction->deposit_group_id
                    ? 'group-'.$transaction->deposit_group_id
                    : 'transaction-'.$transaction->id)
                ->map(fn ($group) => $group->sortBy('id')->values())
                ->sortByDesc(fn ($group): int => (int) $group->max('id'))
                ->values();

            return view('dashboard.customer', [
                'user' => $user,
                'totalWeight' => $user->wasteTransactions()->where('status', 'approved')->sum('weight_kg'),
                'pendingCount' => $user->wasteTransactions()->where('status', 'pending')->count(),
                'depositGroups' => $depositGroups,
                'withdrawals' => $user->balanceWithdrawals()->latest()->limit(5)->get(),
            ]);
        }

        abort(403, 'Role akun tidak valid.');
    }
}
