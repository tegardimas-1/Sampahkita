<?php

namespace App\Http\Controllers;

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

        return view('admin.reports.deposits', [
            'filters' => $filters,
            'rows' => $this->summaries($filters),
            'categories' => WasteCategory::orderBy('name')->get(),
            'rts' => config('bank-sampah.rts', []),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $rows = $this->summaries($filters);

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                throw new \RuntimeException('Tidak dapat membuka output laporan.');
            }

            fputcsv($stream, ['RT', 'Jenis sampah', 'Total berat (kg)', 'Jumlah setoran', 'Nilai setoran (Rp)']);
            foreach ($rows as $row) {
                fputcsv($stream, [
                    $row->rt ?: 'Belum ditentukan',
                    $row->category_name,
                    $row->total_weight,
                    $row->transaction_count,
                    $row->total_value,
                ]);
            }

            fclose($stream);
        }, 'laporan-setoran.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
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

    /**
     * @param array{start_date: string, end_date: string, rt: ?string, waste_category_id: ?int} $filters
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function summaries(array $filters)
    {
        $query = DB::table('waste_transactions')
            ->join('users', 'users.id', '=', 'waste_transactions.user_id')
            ->join('waste_categories', 'waste_categories.id', '=', 'waste_transactions.waste_category_id')
            ->where('waste_transactions.status', 'approved')
            ->whereDate('waste_transactions.created_at', '>=', $filters['start_date'])
            ->whereDate('waste_transactions.created_at', '<=', $filters['end_date'])
            ->select([
                'users.rt',
                'waste_categories.name as category_name',
                'waste_categories.unit',
            ])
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
}
