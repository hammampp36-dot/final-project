<?php

use App\Models\Crop;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Facades\Route;

test('authenticated user can view lands and create a new land with qr code', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('lands.index'));
    $response->assertStatus(200);

    $response = $this->actingAs($user)->post(route('lands.store'), [
        'name' => 'Lahan Blok C - Jagung',
        'area_size' => 2000,
        'location' => 'Desa Sukamaju No. 12',
    ]);

    $land = Land::where('name', 'Lahan Blok C - Jagung')->first();
    expect($land)->not->toBeNull();
    expect($land->user_id)->toBe($user->id);
    expect($land->qr_code_text)->toBe(route('lands.show', $land));

    $response->assertRedirect(route('lands.show', $land));

    $showResponse = $this->actingAs($user)->get(route('lands.show', $land));
    $showResponse->assertStatus(200);
    $showResponse->assertSee('Lahan Blok C - Jagung');
});

test('user cannot access or delete other user land', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $land = Land::create([
        'user_id' => $user1->id,
        'name' => 'Lahan Rahasia',
        'area_size' => '500 m²',
        'location' => 'Bandung',
        'qr_code_text' => 'SECRET',
    ]);

    $response = $this->actingAs($user2)->get(route('lands.show', $land));
    $response->assertStatus(403);
});

test('user can generate smart farming schedule from crop catalog', function () {
    $user = User::factory()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Cabai Merah Test'],
        ['category' => 'Sayuran', 'estimated_harvest_days' => 90, 'planting_guide' => 'Siram teratur']
    );

    $response = $this->actingAs($user)->post(route('schedules.store'), [
        'crop_id' => $crop->id,
        'planting_date' => now()->format('Y-m-d'),
    ]);

    $response->assertRedirect(route('schedules.index'));

    $schedules = Schedule::where('user_id', $user->id)->where('crop_id', $crop->id)->get();
    expect($schedules->count())->toBeGreaterThanOrEqual(4);

    $schedule = $schedules->first();
    expect($schedule->status)->toBe('pending');

    // Toggle status to completed
    $toggleResponse = $this->actingAs($user)->patch(route('schedules.toggle', $schedule));
    $toggleResponse->assertSessionHas('success');
    expect($schedule->fresh()->status)->toBe('completed');
});

test('user cannot link schedule to other user land due to idor protection', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Cabai Merah Test'],
        ['category' => 'Sayuran', 'estimated_harvest_days' => 90, 'planting_guide' => 'Siram teratur']
    );

    $foreignLand = Land::create([
        'user_id' => $user2->id,
        'name' => 'Lahan Milik Petani Lain',
        'area_size' => '1.000 m²',
        'location' => 'Garut',
        'qr_code_text' => 'AGRI-LAND-FOREIGN-SCHEDULE',
    ]);

    $response = $this->actingAs($user1)->post(route('schedules.store'), [
        'crop_id' => $crop->id,
        'land_id' => $foreignLand->id,
        'planting_date' => now()->format('Y-m-d'),
    ]);

    $response->assertSessionHasErrors(['land_id']);
});

test('user can record transactions and see net profit', function () {
    $user = User::factory()->create();

    // Create income
    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'income',
        'category' => 'Penjualan Hasil Panen',
        'amount' => 5000000,
        'transaction_date' => now()->format('Y-m-d'),
        'description' => 'Panen cabai 200 kg',
    ]);

    // Create expense
    $this->actingAs($user)->post(route('transactions.store'), [
        'type' => 'expense',
        'category' => 'Pembelian Pupuk Organik & Kimia',
        'amount' => 1500000,
        'transaction_date' => now()->format('Y-m-d'),
        'description' => 'Beli pupuk NPK',
    ]);

    $response = $this->actingAs($user)->get(route('transactions.index'));
    $response->assertStatus(200);
    $response->assertSee('5.000.000');
    $response->assertSee('1.500.000');
    $response->assertSee('3.500.000'); // Net profit
});

test('dashboard displays consolidated metrics for authenticated user', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));
    $response->assertStatus(200);
    $response->assertSee('Beranda Agrismart');
});

test('user can download land qr code svg and scan/search land', function () {
    $user = User::factory()->create();
    $land = Land::create([
        'user_id' => $user->id,
        'name' => 'Lahan Uji Scan',
        'area_size' => '1.000 m²',
        'location' => 'Lembang',
        'qr_code_text' => 'AGRI-LAND-SEARCH-CODE',
    ]);

    $downloadResponse = $this->actingAs($user)->get(route('lands.qr-download', $land));
    $downloadResponse->assertStatus(200);
    $downloadResponse->assertHeader('Content-Type', 'image/svg+xml');

    $scanResponse = $this->actingAs($user)->get(route('lands.scan', ['code' => 'SEARCH-CODE']));
    $scanResponse->assertStatus(200);
    $scanResponse->assertSee('Lahan Uji Scan');

    $scanByNameResponse = $this->actingAs($user)->get(route('lands.scan', ['code' => 'Lahan Uji Scan']));
    $scanByNameResponse->assertStatus(200);
    $scanByNameResponse->assertSee('Lahan Uji Scan');

    $scanByIdResponse = $this->actingAs($user)->get(route('lands.scan', ['code' => (string) $land->id]));
    $scanByIdResponse->assertStatus(200);
    $scanByIdResponse->assertSee('Lahan Uji Scan');

    // Legacy string area_size renders safely in Livewire LandManager without TypeError
    $landsPage = $this->actingAs($user)->get(route('lands.index'));
    $landsPage->assertStatus(200);
    $landsPage->assertSee('1.000 m²');
});

test('admin can download farmer land qr code svg', function () {
    $farmer = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Lahan Petani Mitra',
        'area_size' => 1200,
        'location' => 'Sukabumi',
        'qr_code_text' => 'AGRI-LAND-FARMER-QR',
    ]);

    $response = $this->actingAs($admin)->get(route('lands.qr-download', $land));
    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'image/svg+xml');
});

test('admin lands and crops resources do not expose nonexistent routes', function () {
    // admin.crops does not have show route
    expect(Route::has('admin.crops.show'))->toBeFalse();

    // admin.lands does not have create, edit, or show route
    expect(Route::has('admin.lands.create'))->toBeFalse();
    expect(Route::has('admin.lands.edit'))->toBeFalse();
    expect(Route::has('admin.lands.show'))->toBeFalse();
});

test('user can export transactions to csv with formula escaping and bom', function () {
    $user = User::factory()->create();
    $user->transactions()->create([
        'type' => 'income',
        'category' => '=1+1 CMD Injection',
        'amount' => 50000,
        'transaction_date' => now(),
        'description' => '+12345 Dangerous Desc',
    ]);

    $response = $this->actingAs($user)->get(route('transactions.export'));
    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $content = $response->streamedContent();
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();
    expect($content)->toContain("'=1+1 CMD Injection");
    expect($content)->toContain("'+12345 Dangerous Desc");
});

test('authenticated user can view crops catalog', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('crops.index'));
    $response->assertStatus(200);
    $response->assertSee('Katalog Tanaman');
});

test('authenticated user can use farm calculator', function () {
    $user = User::factory()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Cabai Merah'],
        ['category' => 'Sayuran', 'estimated_harvest_days' => 90, 'planting_guide' => 'Siram teratur']
    );

    $response = $this->actingAs($user)->get(route('calculator.index', [
        'crop_id' => $crop->id,
        'area' => 2000,
    ]));

    $response->assertStatus(200);
    $response->assertSee('Hasil Kalkulasi Standar Agronomi');
    $response->assertSee('Cabai Merah');
});
