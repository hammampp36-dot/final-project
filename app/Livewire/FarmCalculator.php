<?php

namespace App\Livewire;

use App\Models\Crop;
use App\Models\Land;
use App\Services\FarmCalculatorService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class FarmCalculator extends Component
{
    /**
     * Selected crop ID.
     */
    public ?int $selectedCropId = null;

    /**
     * Optional selected land ID when area is filled from a farmer's land shortcut.
     */
    public ?int $selectedLandId = null;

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
        $this->selectedLandId = null;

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
            $this->selectedLandId = $land->id;
            $this->resetValidation('areaM2');
        }
    }

    /**
     * Calculate agronomic requirements, harvest yield, and optional revenue via FarmCalculatorService.
     *
     * @return array<string, mixed>|null
     */
    public function getCalculationProperty(): ?array
    {
        $selectedCrop = Crop::cachedMasterList()->firstWhere('id', $this->selectedCropId);

        return app(FarmCalculatorService::class)->calculate($selectedCrop, $this->areaM2);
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
