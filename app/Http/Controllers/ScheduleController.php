<?php

namespace App\Http\Controllers;

use App\Models\Crop;
use App\Models\Schedule;
use App\Services\ScheduleGenerator;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    /**
     * Redirect legacy create route to the unified Livewire ScheduleManager UI.
     */
    public function create(Request $request): RedirectResponse
    {
        $params = array_filter([
            'create' => 1,
            'crop_id' => $request->query('crop_id'),
            'land_id' => $request->query('land_id'),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return redirect()->route('schedules.index', $params);
    }

    /**
     * Generate smart schedule recommendations and store in database.
     */
    public function store(Request $request, ScheduleGenerator $scheduleGenerator): RedirectResponse
    {
        $validated = $request->validate([
            'crop_id' => ['required', 'exists:crops,id'],
            'land_id' => [
                'nullable',
                Rule::exists('lands', 'id')->where(function ($query) {
                    if (! Auth::user()?->isAdmin()) {
                        $query->where('user_id', Auth::id());
                    }
                }),
            ],
            'planting_date' => ['required', 'date'],
        ]);

        $crop = Crop::findOrFail($validated['crop_id']);
        $startDate = Carbon::parse($validated['planting_date']);
        $harvestDays = (int) $crop->estimated_harvest_days;
        $scheduleGenerator->generate(
            Auth::user(),
            $crop,
            $startDate,
            isset($validated['land_id']) ? (int) $validated['land_id'] : null
        );

        return redirect()->route('schedules.index')
            ->with('success', "Smart Jadwal untuk {$crop->name} ({$harvestDays} hari) berhasil dibuat otomatis!");
    }

    /**
     * Toggle schedule status (pending / completed).
     */
    public function toggleStatus(Schedule $schedule): RedirectResponse
    {
        abort_if($schedule->user_id !== Auth::id(), 403, 'Akses tidak diizinkan.');

        $newStatus = $schedule->status === 'completed' ? 'pending' : 'completed';
        $schedule->update(['status' => $newStatus]);

        $message = $newStatus === 'completed' ? 'Aktivitas ditandai selesai!' : 'Aktivitas dikembalikan ke pending.';

        return back()->with('success', $message);
    }

    /**
     * Remove the specified schedule from storage.
     */
    public function destroy(Schedule $schedule): RedirectResponse
    {
        abort_if($schedule->user_id !== Auth::id(), 403, 'Akses tidak diizinkan.');

        $schedule->delete();

        return back()->with('success', 'Jadwal aktivitas berhasil dihapus.');
    }
}
