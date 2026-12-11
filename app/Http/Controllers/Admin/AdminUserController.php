<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * Show details of a specific farmer.
     */
    public function show(User $user, TransactionService $transactionService): View
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');
        abort_if($user->isAdmin(), 403, 'Tidak dapat melihat profil administrator melalui menu ini.');

        $user->load([
            'lands',
            'schedules.crop',
            'transactions' => fn ($query) => $query->latest('transaction_date'),
        ]);

        ['totalIncome' => $totalIncome, 'totalExpense' => $totalExpense, 'netProfit' => $netProfit] = $transactionService->summarize($user);

        return view('admin.users.show', compact('user', 'totalIncome', 'totalExpense', 'netProfit'));
    }

    /**
     * Update a farmer's profile information (name and email).
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');
        abort_if($user->isAdmin(), 403, 'Tidak dapat mengubah profil administrator melalui menu ini.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()->route('admin.users.show', $user)
            ->with('success', "Profil petani {$user->name} berhasil diperbarui.");
    }

    /**
     * Suspend or reactivate a farmer account via the users.is_active column
     * (added in migration 2026_12_01_164920_add_is_active_to_users_table).
     */
    public function toggleActive(User $user): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');
        abort_if($user->isAdmin(), 403, 'Tidak dapat menangguhkan akun administrator.');

        $user->update([
            'is_active' => ! (bool) $user->is_active,
        ]);

        $statusLabel = $user->is_active ? 'diaktifkan kembali' : 'ditangguhkan';

        return back()->with('success', "Akun petani {$user->name} berhasil {$statusLabel}.");
    }

    /**
     * Remove the specified farmer from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');
        abort_if($user->isAdmin(), 403, 'Tidak dapat menghapus akun administrator.');

        $userName = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Akun petani {$userName} beserta seluruh data terkait berhasil dihapus.");
    }
}
