<?php

use App\Livewire\CropManager;
use App\Livewire\FarmerSearch;
use App\Livewire\LandManager;
use App\Livewire\ScheduleManager;
use App\Livewire\TransactionManager;
use App\Models\Crop;
use App\Models\Land;
use App\Models\Transaction;
use App\Models\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

test('petani cannot tamper locked isAdmin property on any livewire manager', function (string $componentClass) {
    $farmer = User::factory()->user()->create();

    expect(fn () => Livewire::actingAs($farmer)
        ->test($componentClass)
        ->set('isAdmin', true))
        ->toThrow(CannotUpdateLockedPropertyException::class);
})->with([
    'CropManager' => CropManager::class,
    'LandManager' => LandManager::class,
    'ScheduleManager' => ScheduleManager::class,
    'TransactionManager' => TransactionManager::class,
]);

test('admin-only livewire actions are refused for petani even when called directly', function () {
    $farmer = User::factory()->user()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Cabai Uji Otorisasi'],
        ['category' => 'Sayuran', 'estimated_harvest_days' => 90, 'planting_guide' => 'Panduan uji']
    );
    $transaction = Transaction::create([
        'user_id' => $farmer->id,
        'type' => 'income',
        'category' => 'Penjualan Hasil Panen',
        'amount' => 250000,
        'transaction_date' => now()->format('Y-m-d'),
    ]);

    Livewire::actingAs($farmer)->test(CropManager::class)->call('toggleForm')->assertForbidden();
    Livewire::actingAs($farmer)->test(CropManager::class)->call('editCrop', $crop->id)->assertForbidden();
    Livewire::actingAs($farmer)->test(CropManager::class)->call('saveCrop')->assertForbidden();
    Livewire::actingAs($farmer)->test(CropManager::class)->call('deleteCrop', $crop->id)->assertForbidden();
    Livewire::actingAs($farmer)->test(TransactionManager::class)->call('deleteTransaction', $transaction->id)->assertForbidden();
    Livewire::actingAs($farmer)->test(FarmerSearch::class)->assertForbidden();
});

test('farmer search locks sort properties and safely ignores invalid sort columns', function (string $invalidColumn) {
    $admin = User::factory()->admin()->create();
    $farmer = User::factory()->user()->create(['name' => 'Petani Terdaftar']);

    expect(fn () => Livewire::actingAs($admin)
        ->test(FarmerSearch::class)
        ->set('sortBy', $invalidColumn))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    // Direct property mutation fallback in render() also whitelists safely without error or leak
    $component = new FarmerSearch;
    $component->sortBy = $invalidColumn;
    $component->sortDirection = 'sideways';

    $this->actingAs($admin);
    $view = $component->render();
    $rendered = $view->render();

    expect($rendered)->toContain('Petani Terdaftar');
    expect($rendered)->not->toContain($farmer->password);
})->with(['password', 'remember_token', 'garbage; DROP TABLE users;--']);

test('land manager scopes render and showQr so farmer A cannot access farmer B land', function () {
    $farmerA = User::factory()->user()->create();
    $farmerB = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $landA = Land::create([
        'user_id' => $farmerA->id,
        'name' => 'Lahan Petani A',
        'area_size' => 1000,
        'location' => 'Bogor',
        'qr_code_text' => 'AGRI-LAND-FARMERA1',
    ]);

    $landB = Land::create([
        'user_id' => $farmerB->id,
        'name' => 'Lahan Petani B Rahasia',
        'area_size' => 1500,
        'location' => 'Garut',
        'qr_code_text' => 'AGRI-LAND-FARMERB2',
    ]);

    // Farmer A only sees own land and is blocked from Farmer B QR
    Livewire::actingAs($farmerA)
        ->test(LandManager::class)
        ->assertSee($landA->name)
        ->assertDontSee($landB->name)
        ->call('showQr', $landB->id)
        ->assertForbidden();

    // Tampering selectedLandId directly is blocked by #[Locked]
    expect(fn () => Livewire::actingAs($farmerA)
        ->test(LandManager::class)
        ->set('selectedLandId', $landB->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    // Admin sees all lands and can open Farmer B QR
    Livewire::actingAs($admin)
        ->test(LandManager::class, ['isAdmin' => true])
        ->assertSee($landA->name)
        ->assertSee($landB->name)
        ->call('showQr', $landB->id)
        ->assertOk()
        ->assertSet('selectedLandId', $landB->id);
});

test('schedule manager and schedule controller block linking another farmer land', function () {
    $farmerA = User::factory()->user()->create();
    $farmerB = User::factory()->user()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Jagung Manis IDOR'],
        ['category' => 'Palawija', 'estimated_harvest_days' => 70, 'planting_guide' => 'Panduan']
    );

    $landB = Land::create([
        'user_id' => $farmerB->id,
        'name' => 'Lahan Petani B',
        'area_size' => 2000,
        'location' => 'Cianjur',
        'qr_code_text' => 'AGRI-LAND-IDORB001',
    ]);

    Livewire::actingAs($farmerA)
        ->test(ScheduleManager::class)
        ->set('crop_id', $crop->id)
        ->set('land_id', $landB->id)
        ->set('planting_date', now()->format('Y-m-d'))
        ->call('generateSchedules')
        ->assertHasErrors(['land_id']);

    Livewire::actingAs($farmerA)
        ->test(ScheduleManager::class)
        ->set('crop_id', $crop->id)
        ->set('land_id', $landB->id)
        ->set('activity_name', 'Aktivitas Ilegal')
        ->set('custom_date', now()->format('Y-m-d'))
        ->call('addManualSchedule')
        ->assertHasErrors(['land_id']);

    $this->actingAs($farmerA)
        ->post(route('schedules.store'), [
            'crop_id' => $crop->id,
            'land_id' => $landB->id,
            'planting_date' => now()->format('Y-m-d'),
        ])
        ->assertSessionHasErrors(['land_id']);
});

test('farmer and admin csv exports neutralize hyperlink formula injection and prepend utf-8 bom', function () {
    $farmer = User::factory()->user()->create(['name' => '=HYPERLINK("http://evil","farmer")']);
    $admin = User::factory()->admin()->create();
    $payload = '=HYPERLINK("http://evil","x")';

    Transaction::create([
        'user_id' => $farmer->id,
        'type' => 'expense',
        'category' => $payload,
        'amount' => 150000,
        'transaction_date' => now()->format('Y-m-d'),
        'description' => '@SUM(1+1)',
    ]);

    $farmerCsv = $this->actingAs($farmer)->get(route('transactions.export'))->assertOk()->streamedContent();
    expect(str_starts_with($farmerCsv, "\xEF\xBB\xBF"))->toBeTrue();
    expect($farmerCsv)->toContain('"\'=HYPERLINK(""http://evil"",""x"")"');
    expect($farmerCsv)->toContain("'@SUM(1+1)");

    $adminCsv = $this->actingAs($admin)->get(route('admin.transactions.export'))->assertOk()->streamedContent();
    expect(str_starts_with($adminCsv, "\xEF\xBB\xBF"))->toBeTrue();
    expect($adminCsv)->toContain('"\'=HYPERLINK(""http://evil"",""farmer"")"');
    expect($adminCsv)->toContain('"\'=HYPERLINK(""http://evil"",""x"")"');
    expect($adminCsv)->toContain("'@SUM(1+1)");
});
