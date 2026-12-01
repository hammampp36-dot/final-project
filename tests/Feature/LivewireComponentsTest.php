<?php

use App\Livewire\CropManager;
use App\Livewire\FarmCalculator;
use App\Livewire\FarmerSearch;
use App\Livewire\LandManager;
use App\Livewire\ScheduleManager;
use App\Livewire\TransactionManager;
use App\Models\Crop;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Livewire;

test('farm calculator livewire component calculates real-time', function () {
    $user = User::factory()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Cabai Merah'],
        [
            'category' => 'Sayuran',
            'estimated_harvest_days' => 90,
            'seeds_per_hectare' => 17000,
            'seed_unit' => 'Batang',
            'expected_yield_kg_per_hectare' => 12000,
            'yield_unit' => 'Kg Cabai Segar',
        ]
    );

    Livewire::actingAs($user)
        ->test(FarmCalculator::class, ['cropId' => $crop->id, 'area' => 1000])
        ->assertSee('Cabai Merah')
        ->assertSee('1.700 Batang')
        ->set('areaM2', 2000)
        ->assertSee('3.400 Batang');
});

test('farmer search livewire component filters in real-time', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->user()->create(['name' => 'Budi Santoso Petani', 'email' => 'budi@agrismart.id']);
    User::factory()->user()->create(['name' => 'Siti Aminah Petani', 'email' => 'siti@agrismart.id']);

    Livewire::actingAs($admin)
        ->test(FarmerSearch::class)
        ->assertSee('Budi Santoso Petani')
        ->assertSee('Siti Aminah Petani')
        ->set('search', 'Budi')
        ->assertSee('Budi Santoso Petani')
        ->assertDontSee('Siti Aminah Petani');
});

test('land manager livewire registers land and auto generates qr code', function () {
    $user = User::factory()->user()->create();

    Livewire::actingAs($user)
        ->test(LandManager::class)
        ->set('name', 'Petak Timur Blok C')
        ->set('area_size', 2500)
        ->set('location', 'Desa Sindangasih')
        ->call('saveLand')
        ->assertHasNoErrors()
        ->assertSee('Petak Timur Blok C');

    $this->assertDatabaseHas('lands', [
        'user_id' => $user->id,
        'name' => 'Petak Timur Blok C',
        'area_size' => 2500,
    ]);
});

test('schedule manager livewire generates schedules and toggles status', function () {
    $user = User::factory()->user()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Tomat Mawar'],
        ['category' => 'Sayuran', 'estimated_harvest_days' => 70]
    );

    $test = Livewire::actingAs($user)
        ->test(ScheduleManager::class)
        ->set('crop_id', $crop->id)
        ->set('planting_date', now()->format('Y-m-d'))
        ->call('generateSchedules')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('schedules', [
        'user_id' => $user->id,
        'crop_id' => $crop->id,
    ]);

    $schedule = Schedule::where('user_id', $user->id)->first();
    expect($schedule->status)->toBe('pending');

    $test->call('toggleStatus', $schedule->id);
    expect($schedule->fresh()->status)->toBe('completed');
});

test('transaction manager livewire records income expense and calculates net profit', function () {
    $user = User::factory()->user()->create();

    Livewire::actingAs($user)
        ->test(TransactionManager::class)
        ->set('type', 'income')
        ->set('category', 'Penjualan Hasil Panen')
        ->set('amount', 5000000)
        ->set('transaction_date', now()->format('Y-m-d'))
        ->call('saveTransaction')
        ->assertHasNoErrors()
        ->assertSee('Rp 5.000.000');

    $this->assertDatabaseHas('transactions', [
        'user_id' => $user->id,
        'type' => 'income',
        'amount' => 5000000,
    ]);
});

test('transaction manager livewire prevents regular user from deleting transaction', function () {
    $user = User::factory()->user()->create();
    $tx = Transaction::create([
        'user_id' => $user->id,
        'type' => 'income',
        'category' => 'Penjualan Hasil Panen',
        'amount' => 1000000,
        'transaction_date' => now()->format('Y-m-d'),
    ]);

    Livewire::actingAs($user)
        ->test(TransactionManager::class)
        ->call('deleteTransaction', $tx->id)
        ->assertForbidden();
});

test('crop manager livewire allows admin to add and manage crops', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(CropManager::class, ['isAdmin' => true])
        ->set('name', 'Melon Golden')
        ->set('category', 'Buah')
        ->set('estimated_harvest_days', 65)
        ->set('planting_guide', 'Tanam di bedengan dengan mulsa plastik perak.')
        ->call('saveCrop')
        ->assertHasNoErrors()
        ->assertSee('Melon Golden');

    $this->assertDatabaseHas('crops', [
        'name' => 'Melon Golden',
        'estimated_harvest_days' => 65,
    ]);
});

test('land manager showQr prevents IDOR for unauthorized users', function () {
    $user1 = User::factory()->user()->create();
    $user2 = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $land = Land::create([
        'user_id' => $user1->id,
        'name' => 'Lahan Milik User 1',
        'area_size' => 1000,
        'location' => 'Bogor',
        'qr_code_text' => 'AGRI-LAND-USER1',
    ]);

    // User 2 cannot access User 1's land QR
    Livewire::actingAs($user2)
        ->test(LandManager::class)
        ->call('showQr', $land->id)
        ->assertForbidden();

    // Owner can access
    Livewire::actingAs($user1)
        ->test(LandManager::class)
        ->call('showQr', $land->id)
        ->assertOk()
        ->assertSet('selectedLandId', $land->id);

    // Admin can access
    Livewire::actingAs($admin)
        ->test(LandManager::class, ['isAdmin' => true])
        ->call('showQr', $land->id)
        ->assertOk()
        ->assertSet('selectedLandId', $land->id);
});

test('schedule manager prevents IDOR when linking land', function () {
    $user1 = User::factory()->user()->create();
    $user2 = User::factory()->user()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Bawang Merah IDOR Test'],
        ['category' => 'Sayuran', 'estimated_harvest_days' => 60, 'planting_guide' => 'Siram']
    );

    $foreignLand = Land::create([
        'user_id' => $user2->id,
        'name' => 'Lahan Milik User 2',
        'area_size' => 1500,
        'location' => 'Brebes',
        'qr_code_text' => 'AGRI-LAND-FOREIGN',
    ]);

    // User 1 cannot generate schedule with User 2's land
    Livewire::actingAs($user1)
        ->test(ScheduleManager::class)
        ->set('crop_id', $crop->id)
        ->set('land_id', $foreignLand->id)
        ->set('planting_date', now()->format('Y-m-d'))
        ->call('generateSchedules')
        ->assertHasErrors(['land_id']);

    // User 1 cannot add manual schedule with User 2's land
    Livewire::actingAs($user1)
        ->test(ScheduleManager::class)
        ->set('crop_id', $crop->id)
        ->set('land_id', $foreignLand->id)
        ->set('activity_name', 'Penyiraman Ilegal')
        ->set('custom_date', now()->format('Y-m-d'))
        ->call('addManualSchedule')
        ->assertHasErrors(['land_id']);
});

test('schedule manager addManualSchedule creates schedule with null crop_id for general activities', function () {
    $user = User::factory()->user()->create();

    Livewire::actingAs($user)
        ->test(ScheduleManager::class)
        ->set('crop_id', null)
        ->set('land_id', null)
        ->set('activity_name', 'Pembersihan Saluran Irigasi')
        ->set('custom_date', now()->format('Y-m-d'))
        ->call('addManualSchedule')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('schedules', [
        'user_id' => $user->id,
        'crop_id' => null,
        'activity_name' => 'Pembersihan Saluran Irigasi',
    ]);
});

test('farm calculator matches Tomat and preserves decimals from land area', function () {
    $user = User::factory()->user()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Tomat'],
        [
            'category' => 'Sayuran',
            'estimated_harvest_days' => 70,
            'seeds_per_hectare' => 20000,
            'seed_unit' => 'Batang',
            'expected_yield_kg_per_hectare' => 25000,
            'yield_unit' => 'Kg Buah',
        ]
    );

    $land = Land::create([
        'user_id' => $user->id,
        'name' => 'Petak Desimal',
        'area_size' => '1250.5',
        'location' => 'Malang',
        'qr_code_text' => 'AGRI-LAND-DECIMAL',
    ]);

    Livewire::actingAs($user)
        ->test(FarmCalculator::class, ['cropId' => $crop->id, 'area' => 1000])
        ->assertSee('2.000 Batang')
        ->assertSee('2.500 Kg Buah')
        ->call('setAreaFromLand', $land->id)
        ->assertSet('areaM2', 1250.5);
});

test('livewire managers use pagination of 15', function () {
    $user = User::factory()->user()->create();

    // Create 16 lands
    for ($i = 1; $i <= 16; $i++) {
        Land::create([
            'user_id' => $user->id,
            'name' => "Petak {$i}",
            'area_size' => 1000,
            'location' => 'Bandung',
            'qr_code_text' => "AGRI-LAND-PAG-{$i}",
        ]);
    }

    Livewire::actingAs($user)
        ->test(LandManager::class)
        ->assertViewHas('lands', function ($lands) {
            return $lands instanceof LengthAwarePaginator && $lands->perPage() === 15;
        });
});

test('schedule manager uses unified smart schedule formula without exceeding harvest days', function () {
    $user = User::factory()->user()->create();
    $shortCrop = Crop::firstOrCreate(
        ['name' => 'Kangkung Cepat Panen'],
        ['category' => 'Sayuran', 'estimated_harvest_days' => 25]
    );
    $plantingDate = now()->startOfDay();

    Livewire::actingAs($user)
        ->test(ScheduleManager::class)
        ->set('crop_id', $shortCrop->id)
        ->set('planting_date', $plantingDate->format('Y-m-d'))
        ->call('generateSchedules')
        ->assertHasNoErrors();

    $schedules = Schedule::where('user_id', $user->id)->where('crop_id', $shortCrop->id)->get();
    expect($schedules->count())->toBe(5); // day 0, 1, 7, 14, 25

    $maxDate = $plantingDate->copy()->addDays(25);
    foreach ($schedules as $schedule) {
        expect($schedule->scheduled_date->lessThanOrEqualTo($maxDate))->toBeTrue();
    }
});

test('farm calculator displays validation feedback when area is zero or negative', function () {
    $user = User::factory()->user()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Tomat'],
        ['category' => 'Sayuran', 'estimated_harvest_days' => 75]
    );

    Livewire::actingAs($user)
        ->test(FarmCalculator::class, ['cropId' => $crop->id, 'area' => 1000])
        ->set('areaM2', 0)
        ->assertSee('Luas lahan harus lebih besar dari 0 m²');
});

test('transaction controller enforces min 100 and admin transaction manager hides create form', function () {
    $farmer = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($farmer)
        ->post(route('transactions.store'), [
            'type' => 'expense',
            'category' => Transaction::CATEGORIES['expense'][0],
            'amount' => 50,
            'transaction_date' => now()->format('Y-m-d'),
        ])
        ->assertSessionHasErrors(['amount']);

    Livewire::actingAs($admin)
        ->test(TransactionManager::class, ['isAdmin' => true])
        ->assertDontSee('+ Catat Transaksi Baru')
        ->call('toggleForm')
        ->assertForbidden();
});

test('schedule manager respects timeframe query parameter for admin overdue supervision', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->withQueryParams(['timeframe' => 'overdue'])
        ->test(ScheduleManager::class, ['isAdmin' => true])
        ->assertSet('activeTab', 'overdue');
});

test('schedule manager today and overdue tabs work accurately with date casting on sqlite and mysql', function () {
    $user = User::factory()->user()->create();

    Schedule::create([
        'user_id' => $user->id,
        'activity_name' => 'Penyiraman Pagi Hari Ini',
        'scheduled_date' => now()->format('Y-m-d'),
        'status' => 'pending',
    ]);

    Schedule::create([
        'user_id' => $user->id,
        'activity_name' => 'Pemupukan Terlambat',
        'scheduled_date' => now()->subDays(2)->format('Y-m-d'),
        'status' => 'pending',
    ]);

    Livewire::actingAs($user)
        ->test(ScheduleManager::class)
        ->assertViewHas('counts', fn (array $counts): bool => $counts['today'] === 1 && $counts['overdue'] === 1)
        ->set('activeTab', 'today')
        ->assertSee('Penyiraman Pagi Hari Ini')
        ->assertDontSee('Pemupukan Terlambat')
        ->set('activeTab', 'overdue')
        ->assertSee('Pemupukan Terlambat')
        ->assertDontSee('Penyiraman Pagi Hari Ini');
});
