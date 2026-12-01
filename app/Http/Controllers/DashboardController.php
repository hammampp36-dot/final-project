<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the main application dashboard with consolidated metrics.
     */
    public function index(): View|RedirectResponse
    {
        $user = Auth::user();

        // Administrator diarahkan langsung ke Dashboard Eksekutif Admin
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $totalLands = $user->lands()->count();

        // Conditional aggregate for schedule counts (replaces 3 COUNT queries)
        $scheduleStats = $user->schedules()
            ->selectRaw(
                "COUNT(*) as total_schedules,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count"
            )
            ->first();

        $totalSchedules = (int) ($scheduleStats->total_schedules ?? 0);
        $pendingSchedulesCount = (int) ($scheduleStats->pending_count ?? 0);
        $completedSchedulesCount = (int) ($scheduleStats->completed_count ?? 0);

        // Conditional aggregate for transaction sums (replaces 2 SUM queries)
        $transactionStats = $user->transactions()
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense"
            )
            ->first();

        $totalIncome = (float) ($transactionStats->total_income ?? 0);
        $totalExpense = (float) ($transactionStats->total_expense ?? 0);
        $netProfit = $totalIncome - $totalExpense;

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
            'totalIncome',
            'totalExpense',
            'netProfit',
            'upcomingSchedules',
            'recentTransactions',
            'lands'
        ));
    }
}
