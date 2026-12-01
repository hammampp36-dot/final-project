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
use Illuminate\View\View;

class ScheduleController extends Controller
{
    /**
     * Display a listing of user's farming schedules.
     */
    public function index(Request $request): View
    {
        $today = today();
        $query = Auth::user()->schedules()
            ->with(['crop', 'land'])
            ->orderBy('scheduled_date', 'asc');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->query('timeframe') === 'today') {
            $query->whereDate('scheduled_date', $today);
        } elseif ($request->query('timeframe') === 'overdue') {
            $query->where('status', 'pending')->whereDate('scheduled_date', '<', $today);
        } elseif ($request->query('timeframe') === 'upcoming') {
            $query->whereDate('scheduled_date', '>', $today);
        }

        $schedules = $query->paginate(15)->withQueryString();

        $totalPending = Auth::user()->schedules()->where('status', 'pending')->count();
        $totalCompleted = Auth::user()->schedules()->where('status', 'completed')->count();
        $totalToday = Auth::user()->schedules()->whereDate('scheduled_date', $today)->count();
        $totalOverdue = Auth::user()->schedules()->where('status', 'pending')->whereDate('scheduled_date', '<', $today)->count();

        return view('schedules.index', compact('schedules', 'totalPending', 'totalCompleted', 'totalToday', 'totalOverdue'));
    }

    /**
     * Show the form for creating a new smart schedule from crop catalog.
     */
    public function create(): View
    {
        $crops = Crop::orderBy('name')->get();
        $lands = Auth::user()->lands()->orderBy('name')->get();

        return view('schedules.create', compact('crops', 'lands'));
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
