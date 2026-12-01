<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminTransactionController extends Controller
{
    /**
     * Delete a transaction (Admin privilege for audit/correction).
     */
    public function destroy(Transaction $transaction, TransactionService $transactionService): RedirectResponse
    {
        $desc = $transaction->category.' (Rp '.number_format($transaction->amount, 0, ',', '.').')';
        $transactionService->delete($transaction);

        return redirect()->route('admin.transactions.index')
            ->with('success', "Catatan transaksi kas {$desc} berhasil dihapus oleh administrator.");
    }

    /**
     * Export all system transactions to CSV.
     */
    public function exportCsv(TransactionService $transactionService): StreamedResponse
    {
        $transactions = Transaction::with('user')->latest('transaction_date')->get();

        return $transactionService->exportCsv(
            $transactions,
            includeFarmerColumns: true,
            filename: 'laporan-kas-global-agrismart-'.date('Y-m-d').'.csv'
        );
    }
}
