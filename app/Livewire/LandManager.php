<?php

namespace App\Livewire;

use App\Http\Requests\StoreLandRequest;
use App\Models\Land;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class LandManager extends Component
{
    use WithPagination;

    public string $name = '';

    public ?float $area_size = null;

    public string $location = '';

    public string $search = '';

    #[Locked]
    public ?int $selectedLandId = null;

    #[Locked]
    public ?int $editingLandId = null;

    #[Locked]
    public bool $isAdmin = false;

    public bool $showCreateForm = false;

    public function mount(bool $isAdmin = false): void
    {
        $this->isAdmin = Auth::check() && Auth::user()->isAdmin() && (request()->routeIs('admin.*') || request()->is('admin*') || $isAdmin);

        if (! $this->isAdmin && request()->boolean('create')) {
            $this->showCreateForm = true;
        }
    }

    /**
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        return StoreLandRequest::landRules();
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return StoreLandRequest::landMessages();
    }

    public function toggleCreateForm(): void
    {
        if ($this->showCreateForm) {
            $this->cancelForm();

            return;
        }

        if ($this->isAdmin) {
            abort(403, 'Mode supervisi admin hanya digunakan untuk pemantauan dan pembaruan data lahan.');
        }

        $this->reset(['name', 'area_size', 'location', 'editingLandId']);
        $this->resetValidation();
        $this->showCreateForm = true;
    }

    public function cancelForm(): void
    {
        $this->reset(['name', 'area_size', 'location', 'editingLandId']);
        $this->resetValidation();
        $this->showCreateForm = false;
    }

    public function editLand(int $landId): void
    {
        $land = Land::findOrFail($landId);

        if (! Auth::user()?->isAdmin() && $land->user_id !== Auth::id()) {
            abort(403, 'Akses tidak sah untuk mengubah data petak lahan ini.');
        }

        $this->editingLandId = $land->id;
        $this->name = $land->name;
        $this->area_size = is_numeric($land->area_size) ? (float) $land->area_size : null;
        $this->location = $land->location;
        $this->resetValidation();
        $this->showCreateForm = true;
    }

    public function saveLand(): void
    {
        $validated = $this->validate();

        if ($this->editingLandId !== null) {
            $land = Land::findOrFail($this->editingLandId);

            if (! Auth::user()?->isAdmin() && $land->user_id !== Auth::id()) {
                abort(403, 'Akses tidak sah untuk memperbarui petak lahan ini.');
            }

            $land->update([
                'name' => $validated['name'],
                'area_size' => $validated['area_size'],
                'location' => $validated['location'],
            ]);

            $this->cancelForm();
            session()->flash('success', 'Perubahan data petak lahan berhasil disimpan!');

            return;
        }

        DB::transaction(function () use ($validated): void {
            $land = Land::create([
                'user_id' => Auth::id(),
                'name' => $validated['name'],
                'area_size' => $validated['area_size'],
                'location' => $validated['location'],
                'qr_code_text' => 'pending',
            ]);

            $land->update([
                'qr_code_text' => Land::qrDeepLink($land),
            ]);
        });

        $this->cancelForm();

        session()->flash('success', 'Petak lahan baru berhasil didaftarkan dan QR Code telah diterbitkan!');
    }

    public function deleteLand(int $landId): void
    {
        $land = Land::findOrFail($landId);

        if (! Auth::user()?->isAdmin() && $land->user_id !== Auth::id()) {
            abort(403, 'Akses tidak sah untuk menghapus petak lahan ini.');
        }

        $land->delete();

        if ($this->selectedLandId === $landId) {
            $this->selectedLandId = null;
        }

        if ($this->editingLandId === $landId) {
            $this->cancelForm();
        }

        session()->flash('success', 'Petak lahan berhasil dihapus.');
    }

    public function showQr(int $landId): void
    {
        $land = Auth::user()?->isAdmin()
            ? Land::findOrFail($landId)
            : Land::where('user_id', Auth::id())->find($landId);

        if (! $land) {
            abort(403, 'Akses tidak sah untuk melihat QR Code petak lahan ini.');
        }

        $this->selectedLandId = $land->id;
    }

    public function closeQr(): void
    {
        $this->selectedLandId = null;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $isAdmin = Auth::check() && Auth::user()->isAdmin() && ($this->isAdmin || request()->routeIs('admin.*'));
        $query = ($isAdmin ? Land::with('user') : Land::where('user_id', Auth::id()))
            ->withCount('schedules');

        if (! empty($this->search)) {
            $search = '%'.$this->search.'%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('location', 'like', $search)
                    ->orWhere('qr_code_text', 'like', $search);
            });
        }

        $lands = $query->latest()->paginate(15);
        $selectedLand = null;

        if ($this->selectedLandId) {
            $selectedLand = $isAdmin
                ? Land::find($this->selectedLandId)
                : Land::where('user_id', Auth::id())->find($this->selectedLandId);
        }

        return view('livewire.land-manager', [
            'lands' => $lands,
            'selectedLand' => $selectedLand,
            'isAdmin' => $isAdmin,
        ]);
    }
}
