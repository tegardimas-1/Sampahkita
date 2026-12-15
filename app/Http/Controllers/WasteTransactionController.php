<?php

namespace App\Http\Controllers;

use App\Models\WasteCategory;
use App\Models\WasteTransaction;
use App\Services\BalanceLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Notifications\WasteTransactionStatusChanged;
use App\Services\AuditLogService;

class WasteTransactionController extends Controller
{
    public function receipt(Request $request, WasteTransaction $transaction): View
    {
        abort_unless(
            $request->user()->isAdmin() || $transaction->user_id === $request->user()->id,
            403
        );

        $depositItems = $transaction->deposit_group_id
            ? WasteTransaction::where('deposit_group_id', $transaction->deposit_group_id)
                ->where('user_id', $transaction->user_id)
                ->with('category')
                ->orderBy('id')
                ->get()
            : collect([$transaction->load('category')]);

        return view('transactions.receipt', [
            'transaction' => $transaction->load('user'),
            'depositItems' => $depositItems,
            'totalValue' => $depositItems->sum(fn (WasteTransaction $item): float => $item->total_value),
            'totalWeight' => $depositItems->sum(fn (WasteTransaction $item): float => (float) $item->weight_kg),
        ]);
    }

    public function photo(Request $request, WasteTransaction $transaction): StreamedResponse
    {
        abort_unless(
            $request->user()->isAdmin() || $transaction->user_id === $request->user()->id,
            403
        );
        abort_unless(
            $transaction->photo_path && Storage::disk('local')->exists($transaction->photo_path),
            404
        );

        return Storage::disk('local')->response($transaction->photo_path);
    }

    public function create(): View
    {
        return view('transactions.create', [
            'categories' => WasteCategory::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.waste_category_id' => [
                'required',
                'integer',
                'distinct',
                'exists:waste_categories,id',
            ],
            'items.*.weight_kg' => ['required', 'numeric', 'gt:0', 'max:10000'],
            'items.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $categoryIds = collect($validated['items'])
            ->pluck('waste_category_id')
            ->map(fn ($id): int => (int) $id);
        $categories = WasteCategory::whereIn('id', $categoryIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($categories->count() !== $categoryIds->unique()->count()) {
            throw ValidationException::withMessages([
                'items' => 'Salah satu jenis sampah sudah tidak tersedia. Periksa kembali pilihanmu.',
            ]);
        }

        $depositGroupId = (string) Str::uuid();

        $storedImages = [];
        try {
            DB::transaction(function () use ($validated, $categories, $request, $depositGroupId, &$storedImages): void {
                foreach ($validated['items'] as $item) {
                    $category = $categories->get((int) $item['waste_category_id']);
                    $image = $item['image'] ?? null;
                    $photoPath = null;

                    if ($image) {
                        $photoPath = $image->store('waste-photos', 'local');
                        if (! $photoPath) {
                            throw new \RuntimeException('Foto setoran gagal disimpan.');
                        }
                        $storedImages[] = $photoPath;
                    }

                    WasteTransaction::create([
                        'user_id' => $request->user()->id,
                        'waste_category_id' => $category->id,
                        'weight_kg' => $item['weight_kg'],
                        'estimated_weight_kg' => $item['weight_kg'],
                        'price_per_kg' => $category->price_per_kg,
                        'notes' => $validated['notes'] ?? null,
                        'photo_path' => $photoPath,
                        'status' => 'pending',
                        'deposit_group_id' => $depositGroupId,
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedImages);
            throw $exception;
        }

        return redirect()->route('dashboard')->with('status', 'Pengajuan setoran berhasil dikirim.');
    }

    public function updateStatus(
        Request $request,
        WasteTransaction $transaction,
        string $status,
        BalanceLedgerService $ledger,
        AuditLogService $audit,
    ): RedirectResponse
    {
        $oldStatus = $transaction->status;

        DB::transaction(function () use ($request, $transaction, $status, $ledger): void {
            $lockedTransaction = WasteTransaction::whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            $allowedTransition = ($lockedTransaction->status === 'pending'
                    && in_array($status, ['awaiting_dropoff', 'rejected'], true))
                || ($lockedTransaction->status === 'awaiting_dropoff' && $status === 'approved');

            if (! $allowedTransition) {
                abort(409, 'Status setoran ini tidak dapat diubah lagi.');
            }

            $rejectionReason = null;
            $actualWeight = null;
            if ($status === 'rejected') {
                $reasonField = 'rejection_reason_'.$lockedTransaction->id;
                $validated = $request->validate([
                    $reasonField => ['required', 'string', 'max:1000'],
                ]);
                $rejectionReason = $validated[$reasonField];
            }

            if ($status === 'approved') {
                $validated = $request->validate([
                    'actual_weight_kg' => ['required', 'numeric', 'gt:0', 'max:10000'],
                ]);
                $actualWeight = round((float) $validated['actual_weight_kg'], 2);
            }

            $lockedTransaction->update([
                'status' => $status,
                'rejection_reason' => $rejectionReason,
                ...($status === 'approved' ? [
                    'estimated_weight_kg' => $lockedTransaction->estimated_weight_kg ?? $lockedTransaction->weight_kg,
                    'weight_kg' => $actualWeight,
                    'weighed_at' => now(),
                    'weighed_by' => $request->user()->id,
                ] : []),
            ]);

            if ($status === 'approved') {
                $ledger->credit(
                    $lockedTransaction->user,
                    $actualWeight * (float) $lockedTransaction->price_per_kg,
                    \App\Models\BalanceEntry::TYPE_DEPOSIT,
                    'Setoran #'.$lockedTransaction->id.' · '.number_format($actualWeight, 2, ',', '.').' kg × Rp '.number_format((float) $lockedTransaction->price_per_kg, 0, ',', '.').'/kg',
                    $lockedTransaction,
                    auth()->user(),
                );
            }
        });

        $updatedTransaction = $transaction->fresh();
        $updatedTransaction->user->notify(new WasteTransactionStatusChanged($updatedTransaction));
        $audit->record(
            'deposit.status_changed',
            $updatedTransaction,
            ['status' => $oldStatus],
            ['status' => $status],
            $request->user(),
            $request,
        );

        return redirect()->route('dashboard')->with(
            'status',
            match ($status) {
                'awaiting_dropoff' => 'Pengajuan disetujui. Nasabah diminta membawa sampah ke bank sampah untuk ditimbang petugas.',
                'approved' => 'Hasil timbang tersimpan dan saldo nasabah sudah diperbarui.',
                default => 'Setoran ditolak.',
            }
        );
    }
}
