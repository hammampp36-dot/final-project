<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;

class AdminScheduleController extends Controller
{
    /**
     * Toggle schedule status on behalf of supervision.
     */
    public function toggleStatus(Schedule $schedule): RedirectResponse
    {
        $newStatus = $schedule->status === 'completed' ? 'pending' : 'completed';
        $schedule->update(['status' => $newStatus]);

        return back()->with('success', "Status agenda '{$schedule->activity_name}' milik petani {$schedule->user->name} diperbarui.");
    }

    /**
     * Remove the specified schedule.
     */
    public function destroy(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return back()->with('success', 'Agenda jadwal berhasil dihapus oleh administrator.');
    }
}
