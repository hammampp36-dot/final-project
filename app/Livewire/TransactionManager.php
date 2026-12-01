<?php

namespace App\Livewire;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Transaction;
use App\Services\TransactionService;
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

        if (! $this->isAdmin && request()->boolean('create')) {
            $this->showForm = true;
        }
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

        app(TransactionService::class)->record(Auth::user(), $validated);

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
        app(TransactionService::class)->delete($transaction);

        session()->flash('success', 'Transaksi keuangan berhasil dihapus oleh Administrator.');
    }

    public function updatingFilterType(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $isAdmin = Auth::check() && Auth::user()->isAdmin() && $this->isAdmin;
        $summary = app(TransactionService::class)->summarize($isAdmin ? null : Auth::user());

        $listQuery = $isAdmin ? Transaction::with('user') : Transaction::where('user_id', Auth::id());

        if ($this->filterType === 'income') {
            $listQuery->where('type', 'income');
        } elseif ($this->filterType === 'expense') {
            $listQuery->where('type', 'expense');
        }

        $transactions = $listQuery->orderBy('transaction_date', 'desc')->latest()->paginate(15);

        return view('livewire.transaction-manager', [
            'totalIncome' => $summary['totalIncome'],
            'totalExpense' => $summary['totalExpense'],
            'netProfit' => $summary['netProfit'],
            'transactions' => $transactions,
            'isAdmin' => $isAdmin,
        ]);
    }
}
