<?php

namespace App\Livewire;

use App\Models\Land;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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
    public bool $isAdmin = false;

    public bool $showCreateForm = false;

    public function mount(bool $isAdmin = false): void
    {
        $this->isAdmin = Auth::check() && Auth::user()->isAdmin() && (request()->routeIs('admin.*') || request()->is('admin*') || $isAdmin);
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'area_size' => ['required', 'numeric', 'min:1'],
            'location' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'Nama petak lahan wajib diisi.',
            'area_size.required' => 'Luas lahan wajib diisi.',
            'area_size.min' => 'Luas lahan minimal 1 m².',
            'location.required' => 'Lokasi lahan wajib diisi.',
        ];
    }

    public function toggleCreateForm(): void
    {
        $this->showCreateForm = ! $this->showCreateForm;
    }

    public function saveLand(): void
    {
        $validated = $this->validate();

        $qrCodeText = 'AGRI-LAND-'.strtoupper(Str::random(8));

        Land::create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'area_size' => $validated['area_size'],
            'location' => $validated['location'],
            'qr_code_text' => $qrCodeText,
        ]);

        $this->reset(['name', 'area_size', 'location']);
        $this->showCreateForm = false;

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
        $isAdmin = Auth::check() && Auth::user()->isAdmin() && $this->isAdmin;
        $query = $isAdmin ? Land::with('user') : Land::where('user_id', Auth::id());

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
