<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    /**
     * Redirect legacy create route to the unified Livewire TransactionManager UI.
     */
    public function create(): RedirectResponse
    {
        return redirect()->route('transactions.index', ['create' => 1]);
    }

    /**
     * Store a newly created transaction in storage.
     */
    public function store(StoreTransactionRequest $request, TransactionService $transactionService): RedirectResponse
    {
        $transactionService->record(Auth::user(), $request->validated());

        return redirect()->route('transactions.index')->with('success', 'Transaksi keuangan berhasil dicatat!');
    }

    /**
     * Export all user transactions to a CSV file.
     */
    public function exportCsv(TransactionService $transactionService): StreamedResponse
    {
        $transactions = Auth::user()->transactions()->latest('transaction_date')->get();

        return $transactionService->exportCsv(
            $transactions,
            includeFarmerColumns: false,
            filename: 'laporan-keuangan-agrismart-'.date('Y-m-d').'.csv'
        );
    }

    /**
     * Remove the specified transaction from storage (Restricted to Admin).
     */
    public function destroy(Transaction $transaction, TransactionService $transactionService): RedirectResponse
    {
        // Petani biasa tidak boleh menghapus transaksi untuk menjaga integritas kas
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Akses Ditolak: Petani tidak memiliki izin menghapus atau mengubah catatan keuangan yang telah tersimpan. Hubungi Administrator untuk perbaikan data kas.');
        }

        $transactionService->delete($transaction);

        return redirect()->route('transactions.index')->with('success', 'Catatan transaksi berhasil dihapus oleh administrator.');
    }
}
