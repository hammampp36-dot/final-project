<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * Show details of a specific farmer.
     */
    public function show(User $user, TransactionService $transactionService): View
    {
        abort_if($user->role === 'admin', 404);

        $user->load([
            'lands',
            'schedules.crop',
            'transactions' => fn ($query) => $query->latest('transaction_date'),
        ]);

        ['totalIncome' => $totalIncome, 'totalExpense' => $totalExpense, 'netProfit' => $netProfit] = $transactionService->summarize($user);

        return view('admin.users.show', compact('user', 'totalIncome', 'totalExpense', 'netProfit'));
    }

    /**
     * Remove the specified farmer from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->role === 'admin', 403, 'Tidak dapat menghapus akun administrator.');

        $userName = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Akun petani {$userName} beserta seluruh data terkait berhasil dihapus.");
    }
}
