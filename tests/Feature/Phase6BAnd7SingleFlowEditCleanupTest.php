<?php

use App\Livewire\FarmCalculator;
use App\Livewire\LandManager;
use App\Livewire\ScheduleManager;
use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\User;
use App\Services\FarmCalculatorService;
use App\Services\TransactionService;
use Livewire\Livewire;

test('dashboard tambah buttons lead directly to unified livewire flows and legacy create routes redirect', function () {
    $farmer = User::factory()->user()->create();
    $crop = Crop::create([
        'name' => 'Jagung Manis Uji',
        'category' => 'Palawija',
        'estimated_harvest_days' => 70,
        'planting_guide' => 'Tanam pada kedalaman 3 cm.',
    ]);
    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Blok Utama',
        'area_size' => 2000,
        'location' => 'Lembang',
        'qr_code_text' => 'http://localhost/lands/1',
    ]);

    $this->actingAs($farmer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('lands.index', ['create' => 1]), false)
        ->assertSee(route('schedules.index', ['create' => 1]), false)
        ->assertSee(route('transactions.index', ['create' => 1]), false);

    $this->actingAs($farmer)
        ->get(route('lands.create'))
        ->assertRedirect(route('lands.index', ['create' => 1]));

    $this->actingAs($farmer)
        ->get(route('schedules.create', ['crop_id' => $crop->id, 'land_id' => $land->id]))
        ->assertRedirect(route('schedules.index', ['create' => 1, 'crop_id' => $crop->id, 'land_id' => $land->id]));

    $this->actingAs($farmer)
        ->get(route('transactions.create'))
        ->assertRedirect(route('transactions.index', ['create' => 1]));

    // Livewire forms open when ?create=1 is passed
    $this->actingAs($farmer)
        ->get(route('lands.index', ['create' => 1]))
        ->assertOk()
        ->assertSee('Pendaftaran Petak Lahan &amp; Generate QR Otomatis', false);

    $this->actingAs($farmer)
        ->get(route('transactions.index', ['create' => 1]))
        ->assertOk()
        ->assertSee('Catat Transaksi Keuangan Tani');
});

test('schedule manager pre-fills crop and owned land from query string and ignores foreign land id', function () {
    $farmerA = User::factory()->user()->create();
    $farmerB = User::factory()->user()->create();

    $crop = Crop::create([
        'name' => 'Tomat Cherry Pre-Fill',
        'category' => 'Sayuran Buah',
        'estimated_harvest_days' => 65,
        'planting_guide' => 'Gunakan ajir bambu.',
    ]);

    $landA = Land::create([
        'user_id' => $farmerA->id,
        'name' => 'Lahan Petani A',
        'area_size' => 1200,
        'location' => 'Subang',
        'qr_code_text' => 'http://localhost/lands/10',
    ]);

    $landB = Land::create([
        'user_id' => $farmerB->id,
        'name' => 'Lahan Petani B',
        'area_size' => 900,
        'location' => 'Garut',
        'qr_code_text' => 'http://localhost/lands/11',
    ]);

    // Own crop & land are pre-filled
    Livewire::actingAs($farmerA)
        ->withQueryParams(['crop_id' => $crop->id, 'land_id' => $landA->id])
        ->test(ScheduleManager::class)
        ->assertSet('crop_id', $crop->id)
        ->assertSet('land_id', $landA->id)
        ->assertSee('Tomat Cherry Pre-Fill')
        ->assertSeeHtml('has-[:checked]:border-emerald-600');

    // Foreign land_id is ignored (cannot hijack Farmer B's land)
    Livewire::actingAs($farmerA)
        ->withQueryParams(['crop_id' => $crop->id, 'land_id' => $landB->id])
        ->test(ScheduleManager::class)
        ->assertSet('land_id', $landA->id);
});

test('owner and admin can edit land while other farmers receive 403 and delete warns about related schedules', function () {
    $farmerA = User::factory()->user()->create();
    $farmerB = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $land = Land::create([
        'user_id' => $farmerA->id,
        'name' => 'Blok Lama',
        'area_size' => 1000,
        'location' => 'Desa Lama',
        'qr_code_text' => 'http://localhost/lands/100',
    ]);

    Schedule::create([
        'user_id' => $farmerA->id,
        'land_id' => $land->id,
        'activity_name' => 'Pemupukan Dasar',
        'scheduled_date' => now()->addDay()->format('Y-m-d'),
        'status' => 'pending',
    ]);

    // Farmer A edits own land (QR payload stays unchanged)
    Livewire::actingAs($farmerA)
        ->test(LandManager::class)
        ->assertSee('terhubung dengan 1 jadwal tanam terkait')
        ->call('editLand', $land->id)
        ->set('name', 'Blok Baru Diperbarui')
        ->set('area_size', 1750.5)
        ->set('location', 'Desa Sukamaju Baru')
        ->call('saveLand')
        ->assertHasNoErrors();

    $land->refresh();
    expect($land->name)->toBe('Blok Baru Diperbarui');
    expect((float) $land->area_size)->toBe(1750.5);
    expect($land->location)->toBe('Desa Sukamaju Baru');
    expect($land->qr_code_text)->toBe('http://localhost/lands/100');

    // Negative: invalid area_size rejected during edit
    Livewire::actingAs($farmerA)
        ->test(LandManager::class)
        ->call('editLand', $land->id)
        ->set('area_size', 0)
        ->call('saveLand')
        ->assertHasErrors(['area_size']);

    // Negative IDOR: Farmer B cannot edit Farmer A's land
    Livewire::actingAs($farmerB)
        ->test(LandManager::class)
        ->call('editLand', $land->id)
        ->assertForbidden();

    // Admin can edit farmer's land during supervision
    Livewire::actingAs($admin)
        ->test(LandManager::class, ['isAdmin' => true])
        ->call('editLand', $land->id)
        ->set('name', 'Blok Supervisi Admin')
        ->call('saveLand')
        ->assertHasNoErrors();

    expect($land->fresh()->name)->toBe('Blok Supervisi Admin');
});

test('owner and admin can edit schedule with ownership and validation guards', function () {
    $farmerA = User::factory()->user()->create();
    $farmerB = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $crop = Crop::create([
        'name' => 'Bayam Hijau Edit',
        'category' => 'Sayuran Daun',
        'estimated_harvest_days' => 30,
    ]);
    $landA = Land::create([
        'user_id' => $farmerA->id,
        'name' => 'Petak A',
        'area_size' => 500,
        'location' => 'Cianjur',
        'qr_code_text' => 'http://localhost/lands/201',
    ]);
    $landB = Land::create([
        'user_id' => $farmerB->id,
        'name' => 'Petak B',
        'area_size' => 600,
        'location' => 'Bogor',
        'qr_code_text' => 'http://localhost/lands/202',
    ]);

    $schedule = Schedule::create([
        'user_id' => $farmerA->id,
        'crop_id' => $crop->id,
        'land_id' => $landA->id,
        'activity_name' => 'Penyiraman Pagi',
        'scheduled_date' => '2026-12-05',
        'status' => 'pending',
    ]);

    // Owner updates activity, date, and status
    Livewire::actingAs($farmerA)
        ->test(ScheduleManager::class)
        ->call('editSchedule', $schedule->id)
        ->set('edit_activity_name', 'Penyiraman & Pemupukan Sore')
        ->set('edit_scheduled_date', '2026-12-10')
        ->set('edit_status', 'completed')
        ->call('updateSchedule')
        ->assertHasNoErrors();

    $schedule->refresh();
    expect($schedule->activity_name)->toBe('Penyiraman & Pemupukan Sore');
    expect($schedule->scheduled_date->format('Y-m-d'))->toBe('2026-12-10');
    expect($schedule->status)->toBe('completed');

    // Negative: invalid status & foreign land rejected
    Livewire::actingAs($farmerA)
        ->test(ScheduleManager::class)
        ->call('editSchedule', $schedule->id)
        ->set('edit_status', 'invalid-status')
        ->set('edit_land_id', $landB->id)
        ->call('updateSchedule')
        ->assertHasErrors(['edit_status', 'edit_land_id']);

    // Negative IDOR: Farmer B cannot edit Farmer A's schedule
    Livewire::actingAs($farmerB)
        ->test(ScheduleManager::class)
        ->call('editSchedule', $schedule->id)
        ->assertForbidden();

    // Admin can edit schedule during supervision
    Livewire::actingAs($admin)
        ->test(ScheduleManager::class, ['isAdmin' => true])
        ->call('editSchedule', $schedule->id)
        ->set('edit_activity_name', 'Tindak Lanjut Supervisi Admin')
        ->set('edit_status', 'pending')
        ->call('updateSchedule')
        ->assertHasNoErrors();

    expect($schedule->fresh()->activity_name)->toBe('Tindak Lanjut Supervisi Admin');
    expect($schedule->fresh()->status)->toBe('pending');
});

test('farm calculator exposes schedule shortcut with pre-filled crop and land parameters', function () {
    $farmer = User::factory()->user()->create();
    $crop = Crop::create([
        'name' => 'Cabai Merah Pintasan',
        'category' => 'Sayuran Buah',
        'estimated_harvest_days' => 90,
        'seeds_per_hectare' => 18000,
        'seed_unit' => 'Batang',
        'expected_yield_kg_per_hectare' => 14000,
        'yield_unit' => 'Kg Buah',
        'estimated_price_per_kg' => 30000,
    ]);
    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Lahan Pintasan',
        'area_size' => 1500,
        'location' => 'Bandung',
        'qr_code_text' => 'http://localhost/lands/301',
    ]);

    Livewire::actingAs($farmer)
        ->test(FarmCalculator::class, ['cropId' => $crop->id])
        ->call('setAreaFromLand', $land->id)
        ->assertSet('selectedLandId', $land->id)
        ->assertSee('+ Jadwalkan Tanam Ini')
        ->assertSeeHtml(e(route('schedules.index', [
            'create' => 1,
            'crop_id' => $crop->id,
            'land_id' => $land->id,
        ])));
});

test('admin transactions shows single csv export button and clear audit permission notice', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)
        ->get(route('admin.transactions.index'))
        ->assertOk()
        ->assertSee('Mode Audit Administrator')
        ->assertDontSee('+ Catat Transaksi Baru')
        ->getContent();

    expect(substr_count($html, 'href="'.route('admin.transactions.export').'"'))->toBe(1);
});

test('farm calculator service and transaction service encapsulate business logic cleanly', function () {
    $farmer = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $crop = Crop::create([
        'name' => 'Tomat Service Test',
        'category' => 'Sayuran Buah',
        'estimated_harvest_days' => 75,
        'seeds_per_hectare' => 20000,
        'seed_unit' => 'Batang',
        'urea_kg_per_hectare' => 200,
        'npk_kg_per_hectare' => 300,
        'organic_kg_per_hectare' => 1500,
        'expected_yield_kg_per_hectare' => 25000,
        'yield_unit' => 'Kg Buah',
        'estimated_price_per_kg' => 10000,
    ]);

    $calcService = app(FarmCalculatorService::class);
    $result = $calcService->calculate($crop, 1000.0);

    expect($result)->not->toBeNull();
    expect($result['seeds'])->toBe('2.000 Batang');
    expect($result['harvest_yield'])->toBe('2.500 Kg Buah');
    expect($result['estimated_revenue'])->toBe(25000000.0);
    expect($calcService->calculate($crop, 0.0))->toBeNull();

    $trxService = app(TransactionService::class);
    $income = $trxService->record($farmer, [
        'type' => 'income',
        'category' => 'Penjualan Hasil Panen',
        'amount' => 1000000,
        'transaction_date' => '2026-12-01',
        'description' => '=HYPERLINK("http://evil","x")',
    ]);
    $trxService->record($farmer, [
        'type' => 'expense',
        'category' => 'Pembelian Pupuk & Obat',
        'amount' => 350000,
        'transaction_date' => '2026-12-01',
    ]);

    $summary = $trxService->summarize($farmer);
    expect($summary)->toBe([
        'totalIncome' => 1000000.0,
        'totalExpense' => 350000.0,
        'netProfit' => 650000.0,
    ]);
    expect($trxService->escapeCsvFormula('=SUM(A1)'))->toBe("'=SUM(A1)");

    $this->actingAs($admin);
    $trxService->delete($income, 'Koreksi input ganda');

    $this->assertSoftDeleted('transactions', ['id' => $income->id]);
    expect(AuditLog::where('auditable_id', $income->id)->where('reason', 'Koreksi input ganda')->exists())->toBeTrue();
});

test('dead duplicate folder, dead controllers, and unused wrapper views are removed', function () {
    expect(is_dir(base_path('agrismart')))->toBeFalse();
    expect(file_exists(app_path('Http/Controllers/CropController.php')))->toBeFalse();
    expect(file_exists(app_path('Http/Controllers/CalculatorController.php')))->toBeFalse();

    $removedViews = [
        'resources/views/lands/index.blade.php',
        'resources/views/lands/create.blade.php',
        'resources/views/crops/index.blade.php',
        'resources/views/schedules/index.blade.php',
        'resources/views/schedules/create.blade.php',
        'resources/views/transactions/index.blade.php',
        'resources/views/transactions/create.blade.php',
        'resources/views/calculator/index.blade.php',
        'resources/views/admin/users/index.blade.php',
        'resources/views/admin/crops/index.blade.php',
        'resources/views/admin/lands/index.blade.php',
        'resources/views/admin/schedules/index.blade.php',
        'resources/views/admin/transactions/index.blade.php',
    ];

    foreach ($removedViews as $viewPath) {
        expect(file_exists(base_path($viewPath)))->toBeFalse("Expected {$viewPath} to be deleted.");
    }
});
