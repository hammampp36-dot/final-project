<?php

namespace App\Livewire;

use App\Models\Crop;
use App\Models\Land;
use App\Models\Schedule;
use App\Services\ScheduleGenerator;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ScheduleManager extends Component
{
    use WithPagination;

    public ?int $crop_id = null;

    public ?int $land_id = null;

    public string $planting_date = '';

    public string $activity_name = '';

    public string $custom_date = '';

    public string $activeTab = 'all'; // all, pending, today, overdue, completed

    public bool $isAutoGenerator = true;

    #[Locked]
    public bool $isAdmin = false;

    public function mount(bool $isAdmin = false): void
    {
        $this->isAdmin = Auth::check() && Auth::user()->isAdmin() && (request()->routeIs('admin.*') || request()->is('admin*') || $isAdmin);
        $this->planting_date = now()->format('Y-m-d');
        $this->custom_date = now()->format('Y-m-d');

        $requestedTab = request()->query('timeframe') ?? request()->query('status');
        if (in_array($requestedTab, ['all', 'pending', 'today', 'overdue', 'completed'], true)) {
            $this->activeTab = $requestedTab;
        }

        $firstCrop = Crop::first();
        if ($firstCrop) {
            $this->crop_id = $firstCrop->id;
        }

        $firstLand = Land::where('user_id', Auth::id())->first();
        if ($firstLand) {
            $this->land_id = $firstLand->id;
        }
    }

    public function generateSchedules(): void
    {
        $this->validate([
            'crop_id' => ['required', 'exists:crops,id'],
            'planting_date' => ['required', 'date'],
            'land_id' => [
                'nullable',
                Rule::exists('lands', 'id')->where(function ($query) {
                    if (! Auth::user()?->isAdmin()) {
                        $query->where('user_id', Auth::id());
                    }
                }),
            ],
        ]);

        $crop = Crop::findOrFail($this->crop_id);
        $startDate = Carbon::parse($this->planting_date);
        app(ScheduleGenerator::class)->generate(Auth::user(), $crop, $startDate, $this->land_id);

        session()->flash('success', 'Rangkaian jadwal cerdas budidaya '.$crop->name.' berhasil digenerate otomatis!');
    }

    public function addManualSchedule(): void
    {
        $this->validate([
            'activity_name' => ['required', 'string', 'max:255'],
            'custom_date' => ['required', 'date'],
            'crop_id' => ['nullable', 'exists:crops,id'],
            'land_id' => [
                'nullable',
                Rule::exists('lands', 'id')->where(function ($query) {
                    if (! Auth::user()?->isAdmin()) {
                        $query->where('user_id', Auth::id());
                    }
                }),
            ],
        ]);

        Schedule::create([
            'user_id' => Auth::id(),
            'crop_id' => $this->crop_id ?: null,
            'land_id' => $this->land_id ?: null,
            'activity_name' => $this->activity_name,
            'scheduled_date' => $this->custom_date,
            'status' => 'pending',
        ]);

        $this->reset(['activity_name']);
        session()->flash('success', 'Aktivitas tani baru berhasil ditambahkan ke jadwal.');
    }

    public function toggleStatus(int $scheduleId): void
    {
        $schedule = Schedule::findOrFail($scheduleId);

        if (! Auth::user()?->isAdmin() && $schedule->user_id !== Auth::id()) {
            abort(403);
        }

        $schedule->update([
            'status' => $schedule->status === 'completed' ? 'pending' : 'completed',
        ]);
    }

    public function deleteSchedule(int $scheduleId): void
    {
        $schedule = Schedule::findOrFail($scheduleId);

        if (! Auth::user()?->isAdmin() && $schedule->user_id !== Auth::id()) {
            abort(403);
        }

        $schedule->delete();
        session()->flash('success', 'Jadwal aktivitas berhasil dihapus.');
    }

    public function updatingActiveTab(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $isAdmin = Auth::check() && Auth::user()->isAdmin() && $this->isAdmin;
        $crops = Crop::cachedMasterList();
        $lands = $isAdmin ? Land::orderBy('name')->get() : Land::where('user_id', Auth::id())->orderBy('name')->get();

        $selectedCrop = $this->crop_id ? $crops->firstWhere('id', $this->crop_id) : null;
        $estimatedHarvest = null;

        if ($selectedCrop && $this->planting_date) {
            try {
                $estimatedHarvest = Carbon::parse($this->planting_date)->addDays($selectedCrop->estimated_harvest_days);
            } catch (InvalidFormatException) {
                $this->addError('planting_date', 'Format tanggal tanam tidak valid.');
                $estimatedHarvest = null;
            }
        }

        $query = $isAdmin ? Schedule::with(['crop', 'land', 'user']) : Schedule::with(['crop', 'land'])->where('user_id', Auth::id());

        $today = today();
        $todayDate = $today->format('Y-m-d');

        // Apply Tab Filter
        if ($this->activeTab === 'pending') {
            $query->where('status', 'pending');
        } elseif ($this->activeTab === 'completed') {
            $query->where('status', 'completed');
        } elseif ($this->activeTab === 'today') {
            $query->whereDate('scheduled_date', $today);
        } elseif ($this->activeTab === 'overdue') {
            $query->where('status', 'pending')->whereDate('scheduled_date', '<', $today);
        }

        $schedules = $query->orderBy('scheduled_date', 'asc')->paginate(15);

        // Single conditional aggregate query for all 5 tab counters
        $baseQuery = $isAdmin ? Schedule::query() : Schedule::where('user_id', Auth::id());
        $aggregates = $baseQuery
            ->selectRaw(
                "COUNT(*) as all_count,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN DATE(scheduled_date) = ? THEN 1 ELSE 0 END) as today_count,
                SUM(CASE WHEN status = 'pending' AND DATE(scheduled_date) < ? THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count",
                [$todayDate, $todayDate]
            )
            ->first();

        return view('livewire.schedule-manager', [
            'crops' => $crops,
            'lands' => $lands,
            'selectedCrop' => $selectedCrop,
            'estimatedHarvest' => $estimatedHarvest,
            'schedules' => $schedules,
            'isAdmin' => $isAdmin,
            'counts' => [
                'all' => (int) ($aggregates->all_count ?? 0),
                'pending' => (int) ($aggregates->pending_count ?? 0),
                'today' => (int) ($aggregates->today_count ?? 0),
                'overdue' => (int) ($aggregates->overdue_count ?? 0),
                'completed' => (int) ($aggregates->completed_count ?? 0),
            ],
        ]);
    }
}
