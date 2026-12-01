<?php

use App\Livewire\TransactionManager;
use App\Models\Transaction;
use App\Models\User;
use Livewire\Livewire;

test('transaction controller and livewire transaction manager share identical categories from config', function () {
    $farmer = User::factory()->user()->create();
    $expectedCategories = config('agrismart.transaction_categories');

    $controllerResponse = $this->actingAs($farmer)
        ->get(route('transactions.create'))
        ->assertOk();

    $controllerResponse->assertViewHas('incomeCategories', $expectedCategories['income']);
    $controllerResponse->assertViewHas('expenseCategories', $expectedCategories['expense']);

    Livewire::actingAs($farmer)
        ->test(TransactionManager::class)
        ->assertSet('commonCategories', $expectedCategories);
});

test('both transaction entry points enforce identical min:1 and decimal(15,2) max validation', function (float $invalidAmount) {
    $farmer = User::factory()->user()->create();
    $category = config('agrismart.transaction_categories.expense.0');

    $this->actingAs($farmer)
        ->post(route('transactions.store'), [
            'type' => 'expense',
            'category' => $category,
            'amount' => $invalidAmount,
            'transaction_date' => now()->format('Y-m-d'),
        ])
        ->assertSessionHasErrors(['amount']);

    Livewire::actingAs($farmer)
        ->test(TransactionManager::class)
        ->set('type', 'expense')
        ->set('category', $category)
        ->set('amount', $invalidAmount)
        ->set('transaction_date', now()->format('Y-m-d'))
        ->call('saveTransaction')
        ->assertHasErrors(['amount']);
})->with([0, -100, 10000000000000.00]);

test('both transaction entry points accept min:1 and decimal amounts cleanly', function () {
    $farmer = User::factory()->user()->create();
    $incomeCategory = config('agrismart.transaction_categories.income.0');
    $expenseCategory = config('agrismart.transaction_categories.expense.0');

    $this->actingAs($farmer)
        ->post(route('transactions.store'), [
            'type' => 'income',
            'category' => $incomeCategory,
            'amount' => 1.5,
            'transaction_date' => now()->format('Y-m-d'),
            'description' => 'Transaksi nominal kecil controller',
        ])
        ->assertRedirect(route('transactions.index'));

    Livewire::actingAs($farmer)
        ->test(TransactionManager::class)
        ->set('type', 'expense')
        ->set('category', $expenseCategory)
        ->set('amount', 50.25)
        ->set('transaction_date', now()->format('Y-m-d'))
        ->set('description', 'Transaksi nominal kecil livewire')
        ->call('saveTransaction')
        ->assertHasNoErrors();

    expect(Transaction::where('user_id', $farmer->id)->count())->toBe(2);
});

test('admin transactions page hides record form and blocks admin from recording personal transactions', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.transactions.index'))
        ->assertOk()
        ->assertDontSee('+ Catat Transaksi Baru');

    Livewire::actingAs($admin)
        ->test(TransactionManager::class, ['isAdmin' => true])
        ->assertDontSee('+ Catat Transaksi Baru')
        ->call('toggleForm')
        ->assertForbidden();

    Livewire::actingAs($admin)
        ->test(TransactionManager::class, ['isAdmin' => true])
        ->set('type', 'income')
        ->set('category', config('agrismart.transaction_categories.income.0'))
        ->set('amount', 500000)
        ->set('transaction_date', now()->format('Y-m-d'))
        ->call('saveTransaction')
        ->assertForbidden();

    expect(Transaction::where('user_id', $admin->id)->count())->toBe(0);
});
