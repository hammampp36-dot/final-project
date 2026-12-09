<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Crop;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Display the Executive Agricultural Dashboard for Admins.
     */
    public function index(TransactionService $transactionService): View
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $today = Carbon::today()->format('Y-m-d');

        // Metrik Agregat Global
        $totalFarmers = User::where('role', User::ROLE_USER)->count();
        $totalLands = Land::count();
        $totalCrops = Crop::count();

        ['totalIncome' => $totalIncome, 'totalExpense' => $totalExpense, 'netProfit' => $netProfit] = $transactionService->summarize();

        $scheduleStats = Schedule::query()
            ->selectRaw(
                "COUNT(*) as total_schedules,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'pending' AND DATE(scheduled_date) < ? THEN 1 ELSE 0 END) as overdue_count",
                [$today]
            )
            ->first();

        $totalSchedules = (int) ($scheduleStats->total_schedules ?? 0);
        $totalPendingSchedules = (int) ($scheduleStats->pending_count ?? 0);
        $totalOverdueSchedules = (int) ($scheduleStats->overdue_count ?? 0);

        // 5 Petani Terbaru
        $recentFarmers = User::where('role', User::ROLE_USER)
            ->withCount(['lands', 'schedules'])
            ->latest()
            ->take(5)
            ->get();

        // 5 Transaksi Keuangan Terkini Lintas Petani
        $recentTransactions = Transaction::with('user')
            ->latest('transaction_date')
            ->take(5)
            ->get();

        // 5 Agenda Kritis / Terlewat
        $criticalSchedules = Schedule::with(['user', 'crop', 'land'])
            ->where('status', 'pending')
            ->whereDate('scheduled_date', '<', Carbon::today())
            ->orderBy('scheduled_date', 'asc')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalFarmers',
            'totalLands',
            'totalCrops',
            'totalIncome',
            'totalExpense',
            'netProfit',
            'totalSchedules',
            'totalPendingSchedules',
            'totalOverdueSchedules',
            'recentFarmers',
            'recentTransactions',
            'criticalSchedules'
        ));
    }
}
