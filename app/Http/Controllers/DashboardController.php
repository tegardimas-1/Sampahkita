<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\User;
use App\Models\BalanceWithdrawal;
use App\Models\WasteCategory;
use App\Models\WasteTransaction;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            $filterRules = [
                'status' => ['nullable', Rule::in(['active', 'all', 'pending', 'awaiting_dropoff', 'approved', 'rejected'])],
                'rt' => ['nullable', Rule::in(config('bank-sampah.rts', []))],
                'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date'],
                'waste_category_id' => ['nullable', 'integer', 'exists:waste_categories,id'],
            ];
            if ($request->filled('start_date')) {
                $filterRules['end_date'][] = 'after_or_equal:start_date';
            }
            $filters = $request->validate($filterRules);
            $filters = [
                'status' => $filters['status'] ?? 'active',
                'rt' => $filters['rt'] ?? '',
                'start_date' => $filters['start_date'] ?? '',
                'end_date' => $filters['end_date'] ?? '',
                'waste_category_id' => $filters['waste_category_id'] ?? '',
            ];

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

            $transactionQuery = WasteTransaction::with(['user', 'category']);
            if ($filters['status'] === 'active') {
                $transactionQuery->whereIn('status', ['pending', 'awaiting_dropoff']);
            } elseif ($filters['status'] !== 'all') {
                $transactionQuery->where('status', $filters['status']);
            }
            if ($filters['rt'] !== '') {
                $transactionQuery->whereHas('user', fn ($query) => $query->where('rt', $filters['rt']));
            }
            if ($filters['start_date'] !== '') {
                $transactionQuery->whereDate('created_at', '>=', $filters['start_date']);
            }
            if ($filters['end_date'] !== '') {
                $transactionQuery->whereDate('created_at', '<=', $filters['end_date']);
            }
            if ($filters['waste_category_id'] !== '') {
                $transactionQuery->where('waste_category_id', $filters['waste_category_id']);
            }

            return view('dashboard.admin', [
                'memberCount' => User::where('role', User::ROLE_USER)->count(),
                'pendingUserCount' => User::where('role', User::ROLE_USER)
                    ->where('account_status', User::ACCOUNT_PENDING)
                    ->count(),
                'pendingCount' => WasteTransaction::whereIn('status', ['pending', 'awaiting_dropoff'])->count(),
                'pendingReviewCount' => WasteTransaction::where('status', 'pending')->count(),
                'awaitingDropoffCount' => WasteTransaction::where('status', 'awaiting_dropoff')->count(),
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
                'filters' => $filters,
                'categories' => WasteCategory::orderBy('name')->get(),
                'transactions' => $transactionQuery
                    ->latest()
                    ->paginate(10, ['*'], 'transactions_page')
                    ->withQueryString()
                    ->fragment('setoran'),
                'withdrawals' => BalanceWithdrawal::with('user')
                    ->latest()
                    ->paginate(6, ['*'], 'withdrawals_page')
                    ->fragment('riwayat-penarikan'),
            ]);
        }

        if ($user->role === User::ROLE_USER) {
            $depositFilterRules = [
                'deposit_status' => ['nullable', Rule::in(['all', 'pending', 'awaiting_dropoff', 'approved', 'rejected'])],
                'deposit_category' => ['nullable', 'integer', 'exists:waste_categories,id'],
                'deposit_start_date' => ['nullable', 'date'],
                'deposit_end_date' => ['nullable', 'date'],
            ];
            if ($request->filled('deposit_start_date')) {
                $depositFilterRules['deposit_end_date'][] = 'after_or_equal:deposit_start_date';
            }
            $depositFilters = $request->validate($depositFilterRules);
            $depositFilters = [
                'status' => $depositFilters['deposit_status'] ?? 'all',
                'category' => $depositFilters['deposit_category'] ?? '',
                'start_date' => $depositFilters['deposit_start_date'] ?? '',
                'end_date' => $depositFilters['deposit_end_date'] ?? '',
            ];
            $applyDepositFilters = function ($query) use ($depositFilters): void {
                if ($depositFilters['status'] !== 'all') {
                    $query->where('status', $depositFilters['status']);
                }
                if ($depositFilters['category'] !== '') {
                    $query->where('waste_category_id', $depositFilters['category']);
                }
                if ($depositFilters['start_date'] !== '') {
                    $query->whereDate('created_at', '>=', $depositFilters['start_date']);
                }
                if ($depositFilters['end_date'] !== '') {
                    $query->whereDate('created_at', '<=', $depositFilters['end_date']);
                }
            };

            $depositPageName = 'deposits_page';
            $depositPageSize = 5;
            $groupedDeposits = $user->wasteTransactions()
                ->whereNotNull('deposit_group_id');
            $applyDepositFilters($groupedDeposits);
            $groupedDeposits->select('deposit_group_id')
                ->selectRaw('NULL as transaction_id')
                ->selectRaw('MAX(id) as latest_id')
                ->groupBy('deposit_group_id');
            $legacyDeposits = $user->wasteTransactions()
                ->whereNull('deposit_group_id');
            $applyDepositFilters($legacyDeposits);
            $legacyDeposits->selectRaw('NULL as deposit_group_id')
                ->selectRaw('id as transaction_id')
                ->selectRaw('id as latest_id');
            $depositGroups = DB::query()
                ->fromSub($groupedDeposits->unionAll($legacyDeposits), 'deposit_groups')
                ->orderByDesc('latest_id')
                ->paginate($depositPageSize, ['deposit_group_id', 'transaction_id', 'latest_id'], $depositPageName)
                ->withQueryString();

            $pageGroups = $depositGroups->getCollection();
            $depositGroupIds = $pageGroups->pluck('deposit_group_id')->filter()->values();
            $legacyTransactionIds = $pageGroups->pluck('transaction_id')->filter()->values();
            $transactionQuery = $user->wasteTransactions()->with('category');
            $applyDepositFilters($transactionQuery);

            if ($depositGroupIds->isNotEmpty() && $legacyTransactionIds->isNotEmpty()) {
                $transactionQuery->where(function ($query) use ($depositGroupIds, $legacyTransactionIds): void {
                    $query->whereIn('deposit_group_id', $depositGroupIds)
                        ->orWhereIn('id', $legacyTransactionIds);
                });
            } elseif ($depositGroupIds->isNotEmpty()) {
                $transactionQuery->whereIn('deposit_group_id', $depositGroupIds);
            } elseif ($legacyTransactionIds->isNotEmpty()) {
                $transactionQuery->whereIn('id', $legacyTransactionIds);
            }

            $transactionsByGroup = $transactionQuery->get()
                ->groupBy(fn (WasteTransaction $transaction): string => $transaction->deposit_group_id
                    ? 'group-'.$transaction->deposit_group_id
                    : 'transaction-'.$transaction->id);
            $depositGroups->setCollection($pageGroups->map(function ($group) use ($transactionsByGroup) {
                $groupKey = $group->deposit_group_id !== null
                    ? 'group-'.$group->deposit_group_id
                    : 'transaction-'.$group->transaction_id;

                return $transactionsByGroup->get($groupKey, collect())->sortBy('id')->values();
            }));
            $depositGroups->fragment('riwayat-setoran');

            return view('dashboard.customer', [
                'user' => $user,
                'totalWeight' => $user->wasteTransactions()->where('status', 'approved')->sum('weight_kg'),
                'pendingCount' => $user->wasteTransactions()->where('status', 'pending')->count(),
                'awaitingDropoffCount' => $user->wasteTransactions()->where('status', 'awaiting_dropoff')->count(),
                'recentNotifications' => $user->unreadNotifications()->latest()->limit(5)->get(),
                'unreadNotificationCount' => $user->unreadNotifications()->count(),
                'depositGroups' => $depositGroups,
                'depositFilters' => $depositFilters,
                'depositCategories' => WasteCategory::orderBy('name')->get(),
                'withdrawals' => $user->balanceWithdrawals()
                    ->latest()
                    ->paginate(5, ['*'], 'withdrawals_page')
                    ->fragment('riwayat-penarikan'),
            ]);
        }

        abort(403, 'Role akun tidak valid.');
    }
}
