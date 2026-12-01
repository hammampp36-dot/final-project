<?php

namespace App\Livewire;

use App\Models\Crop;
use App\Models\Land;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class FarmCalculator extends Component
{
    private const DEFAULT_SEEDS_PER_HECTARE = 15000.0;

    private const DEFAULT_SEED_UNIT = 'Bibit / Benih';

    private const DEFAULT_UREA_KG_PER_HECTARE = 200.0;

    private const DEFAULT_NPK_KG_PER_HECTARE = 300.0;

    private const DEFAULT_ORGANIC_KG_PER_HECTARE = 1500.0;

    private const DEFAULT_YIELD_KG_PER_HECTARE = 10000.0;

    private const DEFAULT_YIELD_UNIT = 'Kg Hasil Panen';

    /**
     * Selected crop ID.
     */
    public ?int $selectedCropId = null;

    /**
     * Farm area size in square meters (m²).
     */
    public ?float $areaM2 = 1000;

    /**
     * Mount component.
     */
    public function mount(?int $cropId = null, float $area = 1000): void
    {
        $requestedCropId = request()->query('crop_id') ? (int) request()->query('crop_id') : $cropId;
        $requestedArea = request()->query('area') !== null ? (float) request()->query('area') : $area;

        $firstCrop = Crop::cachedMasterList()->first();
        $this->selectedCropId = $requestedCropId ?: $firstCrop?->id;
        $this->areaM2 = $requestedArea > 0 ? $requestedArea : 1000;
    }

    /**
     * Validate areaM2 live whenever the input changes.
     */
    public function updatedAreaM2(): void
    {
        $this->validateOnly('areaM2', [
            'areaM2' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
        ], [
            'areaM2.required' => 'Luas lahan wajib diisi untuk memulai kalkulasi.',
            'areaM2.numeric' => 'Luas lahan harus berupa angka (m²).',
            'areaM2.gt' => 'Luas lahan harus lebih besar dari 0 m².',
            'areaM2.max' => 'Luas lahan melebihi batas maksimum yang diizinkan.',
        ]);
    }

    /**
     * Fast-fill area size from selected land using numeric m² value.
     */
    public function setAreaFromLand(int $landId): void
    {
        $land = Auth::user()?->isAdmin()
            ? Land::find($landId)
            : Land::where('user_id', Auth::id())->find($landId);

        if (! $land) {
            return;
        }

        $numericArea = is_numeric($land->area_size)
            ? (float) $land->area_size
            : Land::parseAreaSizeToM2($land->area_size);

        if ($numericArea !== null && $numericArea > 0) {
            $this->areaM2 = $numericArea;
            $this->resetValidation('areaM2');
        }
    }

    /**
     * Calculate agronomic requirements, harvest yield, and optional revenue from crop database columns.
     *
     * @return array<string, mixed>|null
     */
    public function getCalculationProperty(): ?array
    {
        $selectedCrop = Crop::cachedMasterList()->firstWhere('id', $this->selectedCropId);

        if (! $selectedCrop || $this->areaM2 === null || $this->areaM2 <= 0) {
            return null;
        }

        $hectares = $this->areaM2 / 10000.0;

        $seedsPerHa = $selectedCrop->seeds_per_hectare ?? self::DEFAULT_SEEDS_PER_HECTARE;
        $seedUnit = $selectedCrop->seed_unit ?: self::DEFAULT_SEED_UNIT;
        $rawSeeds = $seedsPerHa * $hectares;
        $seedDecimals = $rawSeeds < 100 && floor($rawSeeds) != $rawSeeds ? 1 : 0;
        $seedFormatted = number_format(
            $seedDecimals > 0 ? round($rawSeeds, 1) : (int) round($rawSeeds),
            $seedDecimals,
            ',',
            '.'
        ).' '.$seedUnit;

        $fertilizerUrea = round(($selectedCrop->urea_kg_per_hectare ?? self::DEFAULT_UREA_KG_PER_HECTARE) * $hectares, 1);
        $fertilizerNpk = round(($selectedCrop->npk_kg_per_hectare ?? self::DEFAULT_NPK_KG_PER_HECTARE) * $hectares, 1);
        $fertilizerOrganik = round(($selectedCrop->organic_kg_per_hectare ?? self::DEFAULT_ORGANIC_KG_PER_HECTARE) * $hectares, 1);

        $yieldPerHa = $selectedCrop->expected_yield_kg_per_hectare ?? self::DEFAULT_YIELD_KG_PER_HECTARE;
        $yieldUnit = $selectedCrop->yield_unit ?: self::DEFAULT_YIELD_UNIT;
        $expectedYieldKg = $yieldPerHa * $hectares;
        $harvestYieldFormatted = number_format((int) round($expectedYieldKg), 0, ',', '.').' '.$yieldUnit;

        $pricePerKg = $selectedCrop->estimated_price_per_kg;
        $estimatedRevenue = ($pricePerKg !== null && $pricePerKg > 0)
            ? round($expectedYieldKg * $pricePerKg, 0)
            : null;

        return [
            'crop' => $selectedCrop,
            'area' => $this->areaM2,
            'seeds' => $seedFormatted,
            'urea_kg' => $fertilizerUrea,
            'npk_kg' => $fertilizerNpk,
            'organik_kg' => $fertilizerOrganik,
            'harvest_yield' => $harvestYieldFormatted,
            'harvest_yield_kg' => round($expectedYieldKg, 1),
            'harvest_days' => $selectedCrop->estimated_harvest_days,
            'price_per_kg' => $pricePerKg,
            'estimated_revenue' => $estimatedRevenue,
        ];
    }

    public function render(): View
    {
        $crops = Crop::cachedMasterList();
        $userLands = Auth::check() ? Land::where('user_id', Auth::id())->orderBy('name')->get() : collect();

        return view('livewire.farm-calculator', [
            'crops' => $crops,
            'userLands' => $userLands,
            'calculation' => $this->calculation,
        ]);
    }
}
