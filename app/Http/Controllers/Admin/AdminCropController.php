<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Crop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCropController extends Controller
{
    /**
     * Show the form for creating a new crop.
     */
    public function create(): View
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        return view('admin.crops.create');
    }

    /**
     * Store a newly created crop in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('crops', 'name')->whereNull('deleted_at')],
            'category' => ['required', 'string', 'max:100'],
            'estimated_harvest_days' => ['required', 'integer', 'min:1', 'max:1000'],
            'planting_guide' => ['nullable', 'string', 'max:2000'],
            'seeds_per_hectare' => ['nullable', 'numeric', 'min:0'],
            'seed_unit' => ['nullable', 'string', 'max:50'],
            'urea_kg_per_hectare' => ['nullable', 'numeric', 'min:0'],
            'npk_kg_per_hectare' => ['nullable', 'numeric', 'min:0'],
            'organic_kg_per_hectare' => ['nullable', 'numeric', 'min:0'],
            'expected_yield_kg_per_hectare' => ['nullable', 'numeric', 'min:0'],
            'yield_unit' => ['nullable', 'string', 'max:50'],
            'estimated_price_per_kg' => ['nullable', 'numeric', 'min:0'],
        ]);

        Crop::create($validated);

        return redirect()->route('admin.crops.index')
            ->with('success', "Komoditas {$validated['name']} berhasil ditambahkan ke katalog master.");
    }

    /**
     * Show the form for editing the specified crop.
     */
    public function edit(Crop $crop): View
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        return view('admin.crops.edit', compact('crop'));
    }

    /**
     * Update the specified crop in storage.
     */
    public function update(Request $request, Crop $crop): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('crops', 'name')->whereNull('deleted_at')->ignore($crop->id)],
            'category' => ['required', 'string', 'max:100'],
            'estimated_harvest_days' => ['required', 'integer', 'min:1', 'max:1000'],
            'planting_guide' => ['nullable', 'string', 'max:2000'],
            'seeds_per_hectare' => ['nullable', 'numeric', 'min:0'],
            'seed_unit' => ['nullable', 'string', 'max:50'],
            'urea_kg_per_hectare' => ['nullable', 'numeric', 'min:0'],
            'npk_kg_per_hectare' => ['nullable', 'numeric', 'min:0'],
            'organic_kg_per_hectare' => ['nullable', 'numeric', 'min:0'],
            'expected_yield_kg_per_hectare' => ['nullable', 'numeric', 'min:0'],
            'yield_unit' => ['nullable', 'string', 'max:50'],
            'estimated_price_per_kg' => ['nullable', 'numeric', 'min:0'],
        ]);

        $crop->update($validated);

        return redirect()->route('admin.crops.index')
            ->with('success', "Data komoditas {$crop->name} berhasil diperbarui.");
    }

    /**
     * Remove the specified crop from storage.
     */
    public function destroy(Crop $crop): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $cropName = $crop->name;
        $crop->delete();

        return redirect()->route('admin.crops.index')
            ->with('success', "Komoditas {$cropName} berhasil dihapus dari katalog master.");
    }
}
