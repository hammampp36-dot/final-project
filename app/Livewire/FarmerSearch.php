<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class FarmerSearch extends Component
{
    use WithPagination;

    protected const ALLOWED_SORT_COLUMNS = ['name', 'email', 'created_at'];

    protected const ALLOWED_SORT_DIRECTIONS = ['asc', 'desc'];

    public string $search = '';

    #[Locked]
    public string $sortBy = 'created_at';

    #[Locked]
    public string $sortDirection = 'desc';

    public function mount(): void
    {
        if (! Auth::user()?->isAdmin()) {
            abort(403);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function toggleActive(int $userId): void
    {
        if (! Auth::user()?->isAdmin()) {
            abort(403);
        }

        $farmer = User::findOrFail($userId);

        if ($farmer->isAdmin()) {
            abort(403, 'Tidak dapat menangguhkan akun administrator.');
        }

        $farmer->update([
            'is_active' => ! $farmer->isActive(),
        ]);

        $statusLabel = $farmer->isActive() ? 'diaktifkan kembali' : 'ditangguhkan';
        session()->flash('success', "Akun petani {$farmer->name} berhasil {$statusLabel}.");
    }

    public function render()
    {
        if (! Auth::user()?->isAdmin()) {
            abort(403);
        }

        $query = User::where('role', 'user')
            ->withCount(['lands', 'schedules', 'transactions']);

        if (! empty($this->search)) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('email', 'like', '%'.$this->search.'%');
            });
        }

        $sortBy = in_array($this->sortBy, self::ALLOWED_SORT_COLUMNS, true) ? $this->sortBy : 'created_at';
        $sortDirection = in_array(strtolower($this->sortDirection), self::ALLOWED_SORT_DIRECTIONS, true) ? strtolower($this->sortDirection) : 'desc';

        $farmers = $query->orderBy($sortBy, $sortDirection)->paginate(10);

        return view('livewire.farmer-search', [
            'farmers' => $farmers,
        ]);
    }
}
