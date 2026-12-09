<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\FinanceExportService;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminTransactionController extends Controller
{
    /**
     * Delete a transaction (Admin privilege for audit/correction).
     */
    public function destroy(Transaction $transaction, TransactionService $transactionService): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $desc = $transaction->category.' (Rp '.number_format($transaction->amount, 0, ',', '.').')';
        $transactionService->delete($transaction);

        return redirect()->route('admin.transactions.index')
            ->with('success', "Catatan transaksi kas {$desc} berhasil dihapus oleh administrator.");
    }

    /**
     * Export all system transactions to CSV.
     */
    public function exportCsv(Request $request, TransactionService $transactionService): StreamedResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $month = is_string($request->query('month')) ? $request->query('month') : null;
        $dateFrom = is_string($request->query('date_from')) ? $request->query('date_from') : null;
        $dateTo = is_string($request->query('date_to')) ? $request->query('date_to') : null;

        $query = Transaction::with('user')->latest('transaction_date');
        $transactionService->applyDateFilters($query, $month, $dateFrom, $dateTo);

        return $transactionService->exportCsv(
            $query->get(),
            includeFarmerColumns: true,
            filename: 'laporan-kas-global-agrismart-'.date('Y-m-d').'.csv'
        );
    }

    /**
     * Export all system transactions to formatted Excel (.xlsx).
     */
    public function exportExcel(
        Request $request,
        TransactionService $transactionService,
        FinanceExportService $financeExportService
    ): Response {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $month = is_string($request->query('month')) ? $request->query('month') : null;
        $dateFrom = is_string($request->query('date_from')) ? $request->query('date_from') : null;
        $dateTo = is_string($request->query('date_to')) ? $request->query('date_to') : null;

        $query = Transaction::with('user')->latest('transaction_date');
        $transactionService->applyDateFilters($query, $month, $dateFrom, $dateTo);
        $summary = $transactionService->summarize(null, $month, $dateFrom, $dateTo);

        return $financeExportService->exportExcel(
            $query->get(),
            $summary,
            includeFarmerColumns: true,
            title: 'Laporan Kas Global Agrismart (Administrator)',
            filename: 'laporan-kas-global-agrismart-'.date('Y-m-d').'.xlsx'
        );
    }

    /**
     * Export all system transactions to formatted PDF.
     */
    public function exportPdf(
        Request $request,
        TransactionService $transactionService,
        FinanceExportService $financeExportService
    ): Response {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Akses tidak diizinkan.');

        $month = is_string($request->query('month')) ? $request->query('month') : null;
        $dateFrom = is_string($request->query('date_from')) ? $request->query('date_from') : null;
        $dateTo = is_string($request->query('date_to')) ? $request->query('date_to') : null;

        $query = Transaction::with('user')->latest('transaction_date');
        $transactionService->applyDateFilters($query, $month, $dateFrom, $dateTo);
        $summary = $transactionService->summarize(null, $month, $dateFrom, $dateTo);

        return $financeExportService->exportPdf(
            $query->get(),
            $summary,
            includeFarmerColumns: true,
            title: 'Laporan Kas Global Agrismart (Administrator)',
            filename: 'laporan-kas-global-agrismart-'.date('Y-m-d').'.pdf'
        );
    }
}
