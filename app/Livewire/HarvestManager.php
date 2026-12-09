<?php

namespace App\Livewire;

use App\Models\Crop;
use App\Models\Harvest;
use App\Models\Land;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class HarvestManager extends Component
{
    use WithPagination;

    public ?int $land_id = null;

    public ?int $crop_id = null;

    public string $harvest_date = '';

    public ?float $actual_yield_kg = null;

    public string $yield_unit = 'Kg';

    public ?float $selling_price_per_kg = null;

    public string $notes = '';

    public bool $showForm = false;

    #[Locked]
    public ?int $editingHarvestId = null;

    #[Locked]
    public bool $isAdmin = false;

    public function mount(bool $isAdmin = false): void
    {
        $this->isAdmin = Auth::check() && Auth::user()->isAdmin() && (request()->routeIs('admin.*') || request()->is('admin*') || $isAdmin);
        $this->harvest_date = now()->format('Y-m-d');

        if (! $this->isAdmin && request()->boolean('create')) {
            $this->showForm = true;
        }

        $requestedLandId = request()->query('land_id') ? (int) request()->query('land_id') : null;
        if ($requestedLandId) {
            $land = Auth::user()?->isAdmin()
                ? Land::find($requestedLandId)
                : Land::where('user_id', Auth::id())->find($requestedLandId);
            if ($land) {
                $this->land_id = $land->id;
            }
        }

        $requestedCropId = request()->query('crop_id') ? (int) request()->query('crop_id') : null;
        if ($requestedCropId && Crop::whereKey($requestedCropId)->exists()) {
            $this->crop_id = $requestedCropId;
        }
    }

    public function toggleForm(): void
    {
        if ($this->showForm) {
            $this->cancelForm();

            return;
        }

        if ($this->isAdmin) {
            abort(403, 'Mode supervisi admin hanya memantau dan memperbarui catatan panen petani.');
        }

        $this->cancelForm();
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->reset([
            'editingHarvestId',
            'actual_yield_kg',
            'selling_price_per_kg',
            'notes',
        ]);
        $this->yield_unit = 'Kg';
        $this->harvest_date = now()->format('Y-m-d');
        $this->resetValidation();
        $this->showForm = false;
    }

    public function editHarvest(int $harvestId): void
    {
        $harvest = Harvest::findOrFail($harvestId);

        if (! Auth::user()?->isAdmin() && $harvest->user_id !== Auth::id()) {
            abort(403, 'Akses tidak sah untuk mengubah catatan panen ini.');
        }

        $this->editingHarvestId = $harvest->id;
        $this->land_id = $harvest->land_id;
        $this->crop_id = $harvest->crop_id;
        $this->harvest_date = $harvest->harvest_date->format('Y-m-d');
        $this->actual_yield_kg = (float) $harvest->actual_yield_kg;
        $this->yield_unit = $harvest->yield_unit ?: 'Kg';
        $this->selling_price_per_kg = $harvest->selling_price_per_kg !== null ? (float) $harvest->selling_price_per_kg : null;
        $this->notes = (string) ($harvest->notes ?? '');
        $this->resetValidation();
        $this->showForm = true;
    }

    public function saveHarvest(): void
    {
        $ownerId = Auth::id();

        if ($this->editingHarvestId !== null) {
            $existing = Harvest::findOrFail($this->editingHarvestId);
            if (! Auth::user()?->isAdmin() && $existing->user_id !== Auth::id()) {
                abort(403, 'Akses tidak sah untuk memperbarui catatan panen ini.');
            }
            $ownerId = $existing->user_id;
        } elseif ($this->isAdmin) {
            abort(403, 'Administrator tidak mencatat panen pribadi melalui mode supervisi.');
        }

        $validated = $this->validate([
            'land_id' => [
                'nullable',
                Rule::exists('lands', 'id')->where(function ($query) use ($ownerId) {
                    if (! Auth::user()?->isAdmin()) {
                        $query->where('user_id', $ownerId);
                    }
                }),
            ],
            'crop_id' => ['nullable', 'exists:crops,id'],
            'harvest_date' => ['required', 'date'],
            'actual_yield_kg' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'yield_unit' => ['required', 'string', 'max:50'],
            'selling_price_per_kg' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $totalRevenue = ($validated['selling_price_per_kg'] !== null && (float) $validated['selling_price_per_kg'] > 0)
            ? round((float) $validated['actual_yield_kg'] * (float) $validated['selling_price_per_kg'], 2)
            : null;

        $payload = [
            'land_id' => $validated['land_id'] ?: null,
            'crop_id' => $validated['crop_id'] ?: null,
            'harvest_date' => $validated['harvest_date'],
            'actual_yield_kg' => $validated['actual_yield_kg'],
            'yield_unit' => $validated['yield_unit'],
            'selling_price_per_kg' => $validated['selling_price_per_kg'],
            'total_revenue' => $totalRevenue,
            'notes' => $validated['notes'] !== '' ? $validated['notes'] : null,
        ];

        if ($this->editingHarvestId !== null) {
            Harvest::findOrFail($this->editingHarvestId)->update($payload);
            $this->cancelForm();
            session()->flash('success', 'Catatan hasil panen aktual berhasil diperbarui.');

            return;
        }

        Harvest::create(['user_id' => Auth::id(), ...$payload]);
        $this->cancelForm();
        session()->flash('success', 'Catatan hasil panen aktual berhasil disimpan!');
    }

    public function deleteHarvest(int $harvestId): void
    {
        $harvest = Harvest::findOrFail($harvestId);

        if (! Auth::user()?->isAdmin() && $harvest->user_id !== Auth::id()) {
            abort(403, 'Akses tidak sah untuk menghapus catatan panen ini.');
        }

        $harvest->delete();

        if ($this->editingHarvestId === $harvestId) {
            $this->cancelForm();
        }

        session()->flash('success', 'Catatan hasil panen berhasil dihapus.');
    }

    public function render(): View
    {
        $isAdmin = Auth::check() && Auth::user()->isAdmin() && ($this->isAdmin || request()->routeIs('admin.*'));
        $baseQuery = $isAdmin ? Harvest::query() : Harvest::where('user_id', Auth::id());

        $aggregates = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_cycles, COALESCE(SUM(actual_yield_kg), 0) as total_yield, COALESCE(SUM(total_revenue), 0) as total_revenue')
            ->first();

        $harvests = ($isAdmin ? Harvest::with(['user', 'land', 'crop']) : Harvest::with(['land', 'crop'])->where('user_id', Auth::id()))
            ->orderBy('harvest_date', 'desc')
            ->latest()
            ->paginate(15);

        $crops = Crop::cachedMasterList();
        $lands = $isAdmin ? Land::orderBy('name')->get() : Land::where('user_id', Auth::id())->orderBy('name')->get();

        return view('livewire.harvest-manager', [
            'harvests' => $harvests,
            'crops' => $crops,
            'lands' => $lands,
            'isAdmin' => $isAdmin,
            'totalCycles' => (int) ($aggregates->total_cycles ?? 0),
            'totalYieldKg' => (float) ($aggregates->total_yield ?? 0),
            'totalRevenue' => (float) ($aggregates->total_revenue ?? 0),
        ]);
    }
}
