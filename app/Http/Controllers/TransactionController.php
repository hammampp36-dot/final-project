<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Transaction;
use App\Services\FinanceExportService;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
     * Export user transactions (with optional date/month filters) to a CSV file.
     */
    public function exportCsv(Request $request, TransactionService $transactionService): StreamedResponse
    {
        $month = $request->query('month');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = Auth::user()->transactions()->latest('transaction_date');
        $transactionService->applyDateFilters(
            $query,
            is_string($month) ? $month : null,
            is_string($dateFrom) ? $dateFrom : null,
            is_string($dateTo) ? $dateTo : null
        );

        return $transactionService->exportCsv(
            $query->get(),
            includeFarmerColumns: false,
            filename: 'laporan-keuangan-agrismart-'.date('Y-m-d').'.csv'
        );
    }

    /**
     * Export user transactions to a formatted Excel (.xlsx) workbook.
     */
    public function exportExcel(
        Request $request,
        TransactionService $transactionService,
        FinanceExportService $financeExportService
    ): Response {
        $month = is_string($request->query('month')) ? $request->query('month') : null;
        $dateFrom = is_string($request->query('date_from')) ? $request->query('date_from') : null;
        $dateTo = is_string($request->query('date_to')) ? $request->query('date_to') : null;

        $query = Auth::user()->transactions()->latest('transaction_date');
        $transactionService->applyDateFilters($query, $month, $dateFrom, $dateTo);
        $summary = $transactionService->summarize(Auth::user(), $month, $dateFrom, $dateTo);

        return $financeExportService->exportExcel(
            $query->get(),
            $summary,
            includeFarmerColumns: false,
            title: 'Laporan Keuangan Pertanian - '.Auth::user()->name,
            filename: 'laporan-keuangan-agrismart-'.date('Y-m-d').'.xlsx'
        );
    }

    /**
     * Export user transactions to a formatted PDF report.
     */
    public function exportPdf(
        Request $request,
        TransactionService $transactionService,
        FinanceExportService $financeExportService
    ): Response {
        $month = is_string($request->query('month')) ? $request->query('month') : null;
        $dateFrom = is_string($request->query('date_from')) ? $request->query('date_from') : null;
        $dateTo = is_string($request->query('date_to')) ? $request->query('date_to') : null;

        $query = Auth::user()->transactions()->latest('transaction_date');
        $transactionService->applyDateFilters($query, $month, $dateFrom, $dateTo);
        $summary = $transactionService->summarize(Auth::user(), $month, $dateFrom, $dateTo);

        return $financeExportService->exportPdf(
            $query->get(),
            $summary,
            includeFarmerColumns: false,
            title: 'Laporan Keuangan Pertanian - '.Auth::user()->name,
            filename: 'laporan-keuangan-agrismart-'.date('Y-m-d').'.pdf'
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
