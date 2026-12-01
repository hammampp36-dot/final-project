<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
     * Apply optional month (YYYY-MM) and date range (YYYY-MM-DD) filters to a Transaction query.
     *
     * @param  Builder<Transaction>|HasMany<Transaction, User>  $query
     * @return Builder<Transaction>|HasMany<Transaction, User>
     */
    public function applyDateFilters(
        Builder|HasMany $query,
        ?string $month = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): Builder|HasMany {
        if ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->format('Y-m-d');
            $end = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->format('Y-m-d');
            $query->whereDate('transaction_date', '>=', $start)
                ->whereDate('transaction_date', '<=', $end);
        }

        if ($dateFrom !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $query->whereDate('transaction_date', '>=', $dateFrom);
        }

        if ($dateTo !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $query->whereDate('transaction_date', '<=', $dateTo);
        }

        return $query;
    }

    /**
     * Calculate income, expense, and net profit in a single conditional aggregate query.
     *
     * @return array{totalIncome: float, totalExpense: float, netProfit: float}
     */
    public function summarize(
        ?User $user = null,
        ?string $month = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        $query = $user ? $user->transactions() : Transaction::query();
        $this->applyDateFilters($query, $month, $dateFrom, $dateTo);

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
     * Build monthly income-vs-expense comparison series for chart visualization.
     *
     * @return list<array{month: string, label: string, income: float, expense: float, incomePct: int, expensePct: int}>
     */
    public function monthlyComparison(
        ?User $user = null,
        ?string $month = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        $query = $user ? $user->transactions() : Transaction::query();
        $this->applyDateFilters($query, $month, $dateFrom, $dateTo);

        $rows = $query
            ->select(['transaction_date', 'type', 'amount'])
            ->orderBy('transaction_date', 'asc')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $grouped = [];

        foreach ($rows as $row) {
            $key = $row->transaction_date->format('Y-m');
            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'month' => $key,
                    'label' => $row->transaction_date->isoFormat('MMM Y'),
                    'income' => 0.0,
                    'expense' => 0.0,
                ];
            }

            if ($row->type === 'income') {
                $grouped[$key]['income'] += (float) $row->amount;
            } else {
                $grouped[$key]['expense'] += (float) $row->amount;
            }
        }

        ksort($grouped);
        $series = array_slice(array_values($grouped), -6);

        $maxAmount = 1.0;
        foreach ($series as $point) {
            $maxAmount = max($maxAmount, $point['income'], $point['expense']);
        }

        return array_map(
            static fn (array $point): array => [
                'month' => $point['month'],
                'label' => $point['label'],
                'income' => $point['income'],
                'expense' => $point['expense'],
                'incomePct' => (int) round(($point['income'] / $maxAmount) * 100),
                'expensePct' => (int) round(($point['expense'] / $maxAmount) * 100),
            ],
            $series
        );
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
     * Escape leading spreadsheet formula injection characters in CSV/Excel fields.
     */
    public function escapeCsvFormula(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
