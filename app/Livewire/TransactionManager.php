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

    public string $filterMonth = '';

    public string $dateFrom = '';

    public string $dateTo = '';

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

        $requestedMonth = request()->query('month');
        if (is_string($requestedMonth) && preg_match('/^\d{4}-\d{2}$/', $requestedMonth)) {
            $this->filterMonth = $requestedMonth;
        }

        $requestedFrom = request()->query('date_from');
        if (is_string($requestedFrom) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedFrom)) {
            $this->dateFrom = $requestedFrom;
        }

        $requestedTo = request()->query('date_to');
        if (is_string($requestedTo) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedTo)) {
            $this->dateTo = $requestedTo;
        }

        if (! $this->isAdmin && request()->boolean('create')) {
            $this->showForm = true;

            $requestedType = request()->query('type');
            if (in_array($requestedType, ['income', 'expense'], true)) {
                $this->type = $requestedType;
                $this->category = $this->commonCategories[$requestedType][0];
            }

            $requestedCategory = request()->query('category');
            if (is_string($requestedCategory) && in_array($requestedCategory, $this->commonCategories[$this->type] ?? [], true)) {
                $this->category = $requestedCategory;
            }

            $requestedAmount = request()->query('amount');
            if (is_numeric($requestedAmount) && (float) $requestedAmount > 0) {
                $this->amount = (float) $requestedAmount;
            }

            $requestedDescription = request()->query('description');
            if (is_string($requestedDescription) && trim($requestedDescription) !== '') {
                $this->description = mb_substr(trim($requestedDescription), 0, 500);
            }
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

    public function resetDateFilters(): void
    {
        $this->reset(['filterMonth', 'dateFrom', 'dateTo']);
        $this->resetPage();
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

    public function updatingFilterMonth(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $isAdmin = Auth::check() && Auth::user()->isAdmin() && ($this->isAdmin || request()->routeIs('admin.*'));
        $service = app(TransactionService::class);
        $scopeUser = $isAdmin ? null : Auth::user();
        $month = $this->filterMonth !== '' ? $this->filterMonth : null;
        $dateFrom = $this->dateFrom !== '' ? $this->dateFrom : null;
        $dateTo = $this->dateTo !== '' ? $this->dateTo : null;

        $summary = $service->summarize($scopeUser, $month, $dateFrom, $dateTo);
        $chartSeries = $service->monthlyComparison($scopeUser, $month, $dateFrom, $dateTo);

        $listQuery = $isAdmin ? Transaction::with('user') : Transaction::where('user_id', Auth::id());
        $service->applyDateFilters($listQuery, $month, $dateFrom, $dateTo);

        if ($this->filterType === 'income') {
            $listQuery->where('type', 'income');
        } elseif ($this->filterType === 'expense') {
            $listQuery->where('type', 'expense');
        }

        $transactions = $listQuery->orderBy('transaction_date', 'desc')->latest()->paginate(15);

        $exportParams = array_filter([
            'month' => $month,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ], static fn (?string $value): bool => $value !== null && $value !== '');

        return view('livewire.transaction-manager', [
            'totalIncome' => $summary['totalIncome'],
            'totalExpense' => $summary['totalExpense'],
            'netProfit' => $summary['netProfit'],
            'chartSeries' => $chartSeries,
            'exportParams' => $exportParams,
            'transactions' => $transactions,
            'isAdmin' => $isAdmin,
        ]);
    }
}
