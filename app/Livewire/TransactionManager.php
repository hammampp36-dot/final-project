<?php

namespace App\Livewire;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class TransactionManager extends Component
{
    use WithPagination;

    public string $type = 'expense';

    public string $category = 'Pembelian Pupuk & Obat';

    public ?float $amount = null;

    public string $transaction_date = '';

    public string $description = '';

    public string $filterType = 'all'; // all, income, expense

    public bool $showForm = false;

    #[Locked]
    public bool $isAdmin = false;

    /**
     * @var array<string, list<string>>
     */
    public array $commonCategories = [];

    public function mount(bool $isAdmin = false): void
    {
        $this->commonCategories = Transaction::categories();
        $this->isAdmin = Auth::check() && Auth::user()->isAdmin() && (request()->routeIs('admin.*') || request()->is('admin*') || $isAdmin);
        $this->transaction_date = now()->format('Y-m-d');
        $this->category = $this->commonCategories['expense'][0];
    }

    public function updatedType(string $newType): void
    {
        if (isset($this->commonCategories[$newType])) {
            $this->category = $this->commonCategories[$newType][0];
        }
    }

    public function toggleForm(): void
    {
        if ($this->isAdmin) {
            abort(403, 'Mode supervisi admin hanya digunakan untuk pemantauan dan audit transaksi.');
        }

        $this->showForm = ! $this->showForm;
    }

    public function saveTransaction(): void
    {
        if ($this->isAdmin) {
            abort(403, 'Mode supervisi admin tidak diizinkan mencatat transaksi kas petani.');
        }

        $validated = $this->validate(
            StoreTransactionRequest::transactionRules(),
            StoreTransactionRequest::transactionMessages()
        );

        Transaction::create([
            'user_id' => Auth::id(),
            'type' => $validated['type'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'transaction_date' => $validated['transaction_date'],
            'description' => $validated['description'] ?? null,
        ]);

        $this->reset(['amount', 'description']);
        $this->showForm = false;

        session()->flash('success', 'Catatan transaksi kas berhasil dibukukan!');
    }

    public function deleteTransaction(int $transactionId): void
    {
        if (! Auth::user()?->isAdmin()) {
            abort(403, 'Akses Ditolak: Petani tidak memiliki izin audit untuk menghapus data pembukuan keuangan.');
        }

        $transaction = Transaction::findOrFail($transactionId);
        $transaction->delete();

        session()->flash('success', 'Transaksi keuangan berhasil dihapus oleh Administrator.');
    }

    public function updatingFilterType(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $isAdmin = Auth::check() && Auth::user()->isAdmin() && $this->isAdmin;
        $baseQuery = $isAdmin ? Transaction::query() : Transaction::where('user_id', Auth::id());
        $totals = $baseQuery
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense"
            )
            ->first();

        $totalIncome = (float) ($totals->total_income ?? 0);
        $totalExpense = (float) ($totals->total_expense ?? 0);
        $netProfit = $totalIncome - $totalExpense;

        $listQuery = $isAdmin ? Transaction::with('user') : Transaction::where('user_id', Auth::id());

        if ($this->filterType === 'income') {
            $listQuery->where('type', 'income');
        } elseif ($this->filterType === 'expense') {
            $listQuery->where('type', 'expense');
        }

        $transactions = $listQuery->orderBy('transaction_date', 'desc')->latest()->paginate(15);

        return view('livewire.transaction-manager', [
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netProfit' => $netProfit,
            'transactions' => $transactions,
            'isAdmin' => $isAdmin,
        ]);
    }
}
