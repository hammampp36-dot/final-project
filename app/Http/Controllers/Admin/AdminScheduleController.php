<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class AdminScheduleController extends Controller
{
    /**
     * Toggle schedule status on behalf of supervision.
     */
    public function toggleStatus(Schedule $schedule): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $newStatus = $schedule->status === 'completed' ? 'pending' : 'completed';
        $schedule->update(['status' => $newStatus]);

        return back()->with('success', "Status agenda '{$schedule->activity_name}' milik petani ".($schedule->user?->name ?? '-').' diperbarui.');
    }

    /**
     * Remove the specified schedule.
     */
    public function destroy(Schedule $schedule): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $schedule->delete();

        return back()->with('success', 'Agenda jadwal berhasil dihapus oleh administrator.');
    }
}
