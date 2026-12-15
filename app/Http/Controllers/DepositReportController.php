<?php

namespace App\Http\Controllers;

use App\Models\BalanceEntry;
use App\Models\BalanceWithdrawal;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DepositReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $rows = $this->summaries($filters);
        $sales = $this->salesSummaries($filters);
        $depositValue = (float) $rows->sum('total_value');
        $ledgerDepositCredits = $this->depositLedgerCredits($filters);
        $stock = WasteCategory::query()
            ->withSum(['transactions as approved_weight' => fn ($query) => $query->where('status', 'approved')], 'weight_kg')
            ->withSum('sales as sold_weight', 'weight_kg')
            ->orderBy('name')
            ->get();

        return view('admin.reports.deposits', [
            'filters' => $filters,
            'rows' => $rows,
            'sales' => $sales,
            'depositWeight' => (float) $rows->sum('total_weight'),
            'depositValue' => $depositValue,
            'salesValue' => (float) $sales->sum('total_value'),
            'settledWithdrawals' => (float) BalanceWithdrawal::query()
                ->where('status', BalanceWithdrawal::STATUS_COMPLETED)
                ->whereDate('updated_at', '>=', $filters['start_date'])
                ->whereDate('updated_at', '<=', $filters['end_date'])
                ->sum('amount'),
            'ledgerDepositCredits' => $ledgerDepositCredits,
            'depositDifference' => round($ledgerDepositCredits - $depositValue, 2),
            'customerSavings' => (float) User::where('role', User::ROLE_USER)->sum('balance'),
            'stock' => $stock,
            'categories' => WasteCategory::orderBy('name')->get(),
            'rts' => config('bank-sampah.rts', []),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $rows = $this->summaries($filters);
        $sales = $this->salesSummaries($filters);
        $depositValue = (float) $rows->sum('total_value');
        $ledgerDepositCredits = $this->depositLedgerCredits($filters);
        $settledWithdrawals = (float) BalanceWithdrawal::query()
            ->where('status', BalanceWithdrawal::STATUS_COMPLETED)
            ->whereDate('updated_at', '>=', $filters['start_date'])
            ->whereDate('updated_at', '<=', $filters['end_date'])
            ->sum('amount');
        $stock = WasteCategory::query()
            ->withSum(['transactions as approved_weight' => fn ($query) => $query->where('status', 'approved')], 'weight_kg')
            ->withSum('sales as sold_weight', 'weight_kg')
            ->orderBy('name')
            ->get();

        return response()->streamDownload(function () use ($rows, $sales, $depositValue, $ledgerDepositCredits, $settledWithdrawals, $stock): void {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                throw new \RuntimeException('Tidak dapat membuka output laporan.');
            }

            fputcsv($stream, ['Bagian', 'RT', 'Jenis sampah', 'Berat (kg)', 'Jumlah', 'Nilai (Rp)']);
            foreach ($rows as $row) {
                fputcsv($stream, [
                    'Setoran terverifikasi',
                    $row->rt ?: 'Belum ditentukan',
                    $row->category_name,
                    $row->total_weight,
                    $row->transaction_count,
                    $row->total_value,
                ]);
            }
            foreach ($sales as $sale) {
                fputcsv($stream, ['Penjualan', 'Semua RT', $sale->category_name, $sale->total_weight, $sale->sale_count, $sale->total_value]);
            }
            foreach ($stock as $category) {
                $availableWeight = max(0, (float) ($category->approved_weight ?? 0) - (float) ($category->sold_weight ?? 0));
                fputcsv($stream, ['Stok tersedia saat ini', 'Semua RT', $category->name, $availableWeight, '—', '—']);
            }
            fputcsv($stream, ['Penarikan selesai', '—', '—', '—', '—', $settledWithdrawals]);
            fputcsv($stream, ['Kredit setoran di buku besar', '—', '—', '—', '—', $ledgerDepositCredits]);
            fputcsv($stream, ['Selisih setoran dan kredit saldo', '—', '—', '—', '—', round($ledgerDepositCredits - $depositValue, 2)]);

            fclose($stream);
        }, 'laporan-rekonsiliasi-bank-sampah.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{start_date: string, end_date: string, rt: ?string, waste_category_id: ?int}
     */
    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'rt' => ['nullable', 'string', 'in:'.implode(',', config('bank-sampah.rts', []))],
            'waste_category_id' => ['nullable', 'integer', 'exists:waste_categories,id'],
        ]);

        $startDate = $validated['start_date'] ?? now()->startOfMonth()->toDateString();
        $endDate = $validated['end_date'] ?? now()->toDateString();

        if (Carbon::parse($startDate)->gt(Carbon::parse($endDate))) {
            $request->validate(['start_date' => ['after_or_equal:end_date']]);
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'rt' => $validated['rt'] ?? null,
            'waste_category_id' => isset($validated['waste_category_id'])
                ? (int) $validated['waste_category_id']
                : null,
        ];
    }

    private function summaries(array $filters)
    {
        $query = DB::table('waste_transactions')
            ->join('users', 'users.id', '=', 'waste_transactions.user_id')
            ->join('waste_categories', 'waste_categories.id', '=', 'waste_transactions.waste_category_id')
            ->where('waste_transactions.status', 'approved')
            ->whereRaw('DATE(COALESCE(waste_transactions.weighed_at, waste_transactions.created_at)) >= ?', [$filters['start_date']])
            ->whereRaw('DATE(COALESCE(waste_transactions.weighed_at, waste_transactions.created_at)) <= ?', [$filters['end_date']])
            ->select(['users.rt', 'waste_categories.name as category_name', 'waste_categories.unit'])
            ->selectRaw('SUM(waste_transactions.weight_kg) as total_weight')
            ->selectRaw('SUM(waste_transactions.weight_kg * waste_transactions.price_per_kg) as total_value')
            ->selectRaw('COUNT(waste_transactions.id) as transaction_count')
            ->groupBy('users.rt', 'waste_categories.id', 'waste_categories.name', 'waste_categories.unit')
            ->orderBy('users.rt')
            ->orderBy('waste_categories.name');

        if ($filters['rt'] !== null) {
            $query->where('users.rt', $filters['rt']);
        }
        if ($filters['waste_category_id'] !== null) {
            $query->where('waste_categories.id', $filters['waste_category_id']);
        }

        return $query->get();
    }

    private function salesSummaries(array $filters)
    {
        $query = DB::table('collector_sales')
            ->join('waste_categories', 'waste_categories.id', '=', 'collector_sales.waste_category_id')
            ->whereDate('collector_sales.sale_date', '>=', $filters['start_date'])
            ->whereDate('collector_sales.sale_date', '<=', $filters['end_date'])
            ->select(['waste_categories.name as category_name', 'waste_categories.unit'])
            ->selectRaw('SUM(collector_sales.weight_kg) as total_weight')
            ->selectRaw('SUM(collector_sales.weight_kg * collector_sales.price_per_kg) as total_value')
            ->selectRaw('COUNT(collector_sales.id) as sale_count')
            ->groupBy('waste_categories.id', 'waste_categories.name', 'waste_categories.unit')
            ->orderBy('waste_categories.name');

        if ($filters['waste_category_id'] !== null) {
            $query->where('waste_categories.id', $filters['waste_category_id']);
        }

        return $query->get();
    }

    private function depositLedgerCredits(array $filters): float
    {
        $query = DB::table('balance_entries')
            ->join('waste_transactions', function ($join): void {
                $join->on('waste_transactions.id', '=', 'balance_entries.reference_id')
                    ->where('balance_entries.reference_type', '=', 'WasteTransaction');
            })
            ->join('users', 'users.id', '=', 'waste_transactions.user_id')
            ->join('waste_categories', 'waste_categories.id', '=', 'waste_transactions.waste_category_id')
            ->where('balance_entries.entry_type', BalanceEntry::TYPE_DEPOSIT)
            ->whereDate('balance_entries.created_at', '>=', $filters['start_date'])
            ->whereDate('balance_entries.created_at', '<=', $filters['end_date']);

        if ($filters['rt'] !== null) {
            $query->where('users.rt', $filters['rt']);
        }
        if ($filters['waste_category_id'] !== null) {
            $query->where('waste_categories.id', $filters['waste_category_id']);
        }

        return (float) $query->sum('balance_entries.amount');
    }
}
