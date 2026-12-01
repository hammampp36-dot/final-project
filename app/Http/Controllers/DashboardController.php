<?php

namespace App\Http\Controllers;

use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the main application dashboard with consolidated metrics.
     */
    public function index(TransactionService $transactionService): View|RedirectResponse
    {
        $user = Auth::user();

        // Administrator diarahkan langsung ke Dashboard Eksekutif Admin
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $totalLands = $user->lands()->count();

        $todayDate = today()->format('Y-m-d');

        // Conditional aggregate for schedule counts (single query for total, pending, completed, today, overdue)
        $scheduleStats = $user->schedules()
            ->selectRaw(
                "COUNT(*) as total_schedules,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN status = 'pending' AND DATE(scheduled_date) = ? THEN 1 ELSE 0 END) as today_count,
                SUM(CASE WHEN status = 'pending' AND DATE(scheduled_date) < ? THEN 1 ELSE 0 END) as overdue_count",
                [$todayDate, $todayDate]
            )
            ->first();

        $totalSchedules = (int) ($scheduleStats->total_schedules ?? 0);
        $pendingSchedulesCount = (int) ($scheduleStats->pending_count ?? 0);
        $completedSchedulesCount = (int) ($scheduleStats->completed_count ?? 0);
        $todaySchedulesCount = (int) ($scheduleStats->today_count ?? 0);
        $overdueSchedulesCount = (int) ($scheduleStats->overdue_count ?? 0);

        ['totalIncome' => $totalIncome, 'totalExpense' => $totalExpense, 'netProfit' => $netProfit] = $transactionService->summarize($user);

        $upcomingSchedules = $user->schedules()
            ->with(['crop', 'land'])
            ->where('status', 'pending')
            ->orderBy('scheduled_date', 'asc')
            ->take(5)
            ->get();

        $recentTransactions = $user->transactions()
            ->latest('transaction_date')
            ->take(5)
            ->get();

        $lands = $user->lands()->latest()->take(3)->get();

        return view('dashboard', compact(
            'totalLands',
            'totalSchedules',
            'pendingSchedulesCount',
            'completedSchedulesCount',
            'todaySchedulesCount',
            'overdueSchedulesCount',
            'totalIncome',
            'totalExpense',
            'netProfit',
            'upcomingSchedules',
            'recentTransactions',
            'lands'
        ));
    }
}
