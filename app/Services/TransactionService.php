<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionService
{
    /**
     * Record a validated financial transaction for a farmer.
     *
     * @param  array{type: string, category: string, amount: float|int|string, transaction_date: string, description?: string|null}  $data
     */
    public function record(User $user, array $data): Transaction
    {
        return $user->transactions()->create([
            'type' => $data['type'],
            'category' => $data['category'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'description' => $data['description'] ?? null,
        ]);
    }

    /**
     * Calculate income, expense, and net profit in a single conditional aggregate query.
     *
     * @return array{totalIncome: float, totalExpense: float, netProfit: float}
     */
    public function summarize(?User $user = null): array
    {
        $query = $user ? $user->transactions() : Transaction::query();

        $totals = $query
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense"
            )
            ->first();

        $totalIncome = (float) ($totals->total_income ?? 0);
        $totalExpense = (float) ($totals->total_expense ?? 0);

        return [
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netProfit' => $totalIncome - $totalExpense,
        ];
    }

    /**
     * Soft-delete a transaction while recording an optional audit reason.
     */
    public function delete(Transaction $transaction, ?string $reason = null): void
    {
        if ($reason !== null) {
            $transaction->auditReason = $reason;
        }

        $transaction->delete();
    }

    /**
     * Stream a formula-injection-safe UTF-8 BOM CSV export of transactions.
     *
     * @param  Collection<int, Transaction>  $transactions
     */
    public function exportCsv(Collection $transactions, bool $includeFarmerColumns, string $filename): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($transactions, $includeFarmerColumns): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            if ($includeFarmerColumns) {
                fputcsv($handle, ['ID', 'Nama Petani', 'Email Petani', 'Tanggal', 'Tipe', 'Kategori', 'Nominal (Rp)', 'Keterangan']);
            } else {
                fputcsv($handle, ['ID', 'Tanggal', 'Tipe', 'Kategori', 'Nominal (Rp)', 'Keterangan']);
            }

            foreach ($transactions as $trx) {
                $row = $includeFarmerColumns
                    ? [
                        $trx->id,
                        $this->escapeCsvFormula($trx->user?->name ?? 'N/A'),
                        $this->escapeCsvFormula($trx->user?->email ?? 'N/A'),
                        $trx->transaction_date->format('Y-m-d'),
                        $trx->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                        $this->escapeCsvFormula($trx->category),
                        $trx->amount,
                        $this->escapeCsvFormula($trx->description ?: '-'),
                    ]
                    : [
                        $trx->id,
                        $trx->transaction_date->format('Y-m-d'),
                        $trx->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                        $this->escapeCsvFormula($trx->category),
                        $trx->amount,
                        $this->escapeCsvFormula($trx->description ?: '-'),
                    ];

                fputcsv($handle, $row);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Escape leading spreadsheet formula injection characters in CSV fields.
     */
    public function escapeCsvFormula(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
