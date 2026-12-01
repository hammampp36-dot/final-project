<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTransactionController extends Controller
{
    /**
     * Display a listing of all financial transactions across all farmers.
     */
    public function index(Request $request): View
    {
        $query = Transaction::with('user')->latest('transaction_date');

        if ($request->filled('farmer_id')) {
            $query->where('user_id', $request->query('farmer_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        $transactions = $query->paginate(15)->withQueryString();

        $totals = Transaction::query()
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense"
            )
            ->first();

        $totalIncome = (float) ($totals->total_income ?? 0);
        $totalExpense = (float) ($totals->total_expense ?? 0);
        $netProfit = $totalIncome - $totalExpense;

        $farmers = User::where('role', 'user')->orderBy('name')->get();

        return view('admin.transactions.index', compact(
            'transactions',
            'totalIncome',
            'totalExpense',
            'netProfit',
            'farmers'
        ));
    }

    /**
     * Delete a transaction (Admin privilege for audit/correction).
     */
    public function destroy(Transaction $transaction): RedirectResponse
    {
        $desc = $transaction->category.' (Rp '.number_format($transaction->amount, 0, ',', '.').')';
        $transaction->delete();

        return redirect()->route('admin.transactions.index')
            ->with('success', "Catatan transaksi kas {$desc} berhasil dihapus oleh administrator.");
    }

    /**
     * Export all system transactions to CSV.
     */
    public function exportCsv()
    {
        $transactions = Transaction::with('user')->latest('transaction_date')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-kas-global-agrismart-'.date('Y-m-d').'.csv"',
        ];

        $callback = function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID', 'Nama Petani', 'Email Petani', 'Tanggal', 'Tipe', 'Kategori', 'Nominal (Rp)', 'Keterangan']);

            foreach ($transactions as $trx) {
                fputcsv($handle, [
                    $trx->id,
                    $this->escapeCsvFormula($trx->user?->name ?? 'N/A'),
                    $this->escapeCsvFormula($trx->user?->email ?? 'N/A'),
                    $trx->transaction_date->format('Y-m-d'),
                    $trx->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                    $this->escapeCsvFormula($trx->category),
                    $trx->amount,
                    $this->escapeCsvFormula($trx->description ?: '-'),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Escape leading formula injection characters in CSV fields.
     */
    private function escapeCsvFormula(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
