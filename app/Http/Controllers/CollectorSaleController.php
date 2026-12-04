<?php

namespace App\Http\Controllers;

use App\Models\CollectorSale;
use App\Models\WasteCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CollectorSaleController extends Controller
{
    public function index(): View
    {
        $categories = WasteCategory::query()
            ->withSum(['transactions as approved_weight' => fn ($query) => $query->where('status', 'approved')], 'weight_kg')
            ->withSum('sales as sold_weight', 'weight_kg')
            ->orderBy('name')
            ->get();

        return view('admin.sales.index', [
            'categories' => $categories,
            'sales' => CollectorSale::with(['category', 'recorder'])->latest('sale_date')->latest()->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'waste_category_id' => ['required', 'integer', 'exists:waste_categories,id'],
            'buyer_name' => ['required', 'string', 'max:255'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'price_per_kg' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'sale_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $category = WasteCategory::whereKey($validated['waste_category_id'])
                ->lockForUpdate()
                ->firstOrFail();
            $approvedWeight = (float) $category->transactions()
                ->where('status', 'approved')
                ->sum('weight_kg');
            $soldWeight = (float) $category->sales()->sum('weight_kg');
            $availableWeight = round($approvedWeight - $soldWeight, 2);

            if ((float) $validated['weight_kg'] > $availableWeight) {
                throw ValidationException::withMessages([
                    'weight_kg' => 'Stok '.$category->name.' yang tersedia hanya '.number_format($availableWeight, 2, ',', '.').' kg.',
                ]);
            }

            CollectorSale::create([
                ...$validated,
                'recorded_by' => $request->user()->id,
            ]);
        });

        return redirect()->route('admin.sales.index')->with('status', 'Penjualan ke pengepul berhasil dicatat.');
    }
}
