<?php

namespace App\Http\Controllers;

use App\Models\WasteCategory;
use App\Models\WasteCategoryPriceHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WasteCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => WasteCategory::with('priceHistories')->orderBy('name')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:waste_categories,name'],
            'unit' => ['required', 'string', 'max:20'],
            'price_per_kg' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
        ]);

        WasteCategory::create([...$validated, 'is_active' => true]);

        return back()->with('status', 'Jenis sampah berhasil ditambahkan.');
    }

    public function update(Request $request, WasteCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:waste_categories,name,'.$category->id],
            'unit' => ['required', 'string', 'max:20'],
            'price_per_kg' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $category, $validated): void {
            $oldPrice = (float) $category->price_per_kg;
            $newPrice = (float) $validated['price_per_kg'];

            $category->update([
                ...$validated,
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($oldPrice !== $newPrice) {
                WasteCategoryPriceHistory::create([
                    'waste_category_id' => $category->id,
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                    'actor_id' => $request->user()->id,
                ]);
            }
        });

        return back()->with('status', 'Jenis sampah berhasil diperbarui.');
    }
}
