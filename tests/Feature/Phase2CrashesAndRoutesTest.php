<?php

use App\Livewire\LandManager;
use App\Livewire\ScheduleManager;
use App\Models\Crop;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

test('creating land via controller form renders cleanly across lands, schedules, calculator, and admin lands', function () {
    $farmer = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($farmer)
        ->get(route('lands.create'))
        ->assertRedirect(route('lands.index', ['create' => 1]));

    $this->actingAs($farmer)->post(route('lands.store'), [
        'name' => 'Lahan Numerik Uji',
        'area_size' => 1500.5,
        'location' => 'Lembang, Bandung Barat',
    ])->assertRedirect();

    $this->actingAs($farmer)->get(route('lands.index'))->assertOk()->assertSee('1.500,50 m²');
    $this->actingAs($farmer)->get(route('schedules.index'))->assertOk();
    $this->actingAs($farmer)->get(route('calculator.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.lands.index'))->assertOk()->assertSee('Lahan Numerik Uji');
});

test('shared land validation rejects non-numeric, zero, and oversized area_size in controller and livewire', function (mixed $invalidArea) {
    $farmer = User::factory()->user()->create();

    $this->actingAs($farmer)
        ->post(route('lands.store'), [
            'name' => 'Lahan Tidak Valid',
            'area_size' => $invalidArea,
            'location' => 'Bandung',
        ])
        ->assertSessionHasErrors(['area_size']);

    Livewire::actingAs($farmer)
        ->test(LandManager::class)
        ->set('name', 'Lahan Tidak Valid')
        ->set('area_size', is_numeric($invalidArea) ? (float) $invalidArea : null)
        ->set('location', 'Bandung')
        ->call('saveLand')
        ->assertHasErrors(['area_size']);
})->with(['abc', 0, -50, 99999999999]);

test('area size parser converts legacy Indonesian text formats and logs unparseable values without crashing', function () {
    expect(Land::parseAreaSizeToM2('1.500 m²'))->toBe(1500.0);
    expect(Land::parseAreaSizeToM2('0.5 Hektar'))->toBe(5000.0);
    expect(Land::parseAreaSizeToM2('2,5 ha'))->toBe(25000.0);
    expect(Land::parseAreaSizeToM2('1.500,25 m²'))->toBe(1500.25);
    expect(Land::parseAreaSizeToM2('tidak diketahui'))->toBeNull();

    // Null-safe Blade formatting
    $emptyLand = new Land(['area_size' => null]);
    expect($emptyLand->formatted_area_size)->toBe('0 m²');

    // Run migration logic against legacy text + unparseable text and ensure warning is logged
    Log::spy();
    $farmer = User::factory()->user()->create();

    $hectareId = DB::table('lands')->insertGetId([
        'user_id' => $farmer->id,
        'name' => 'Legacy Hektar',
        'area_size' => '0.5 Hektar',
        'location' => 'Subang',
        'qr_code_text' => 'AGRI-LAND-LEG00001',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $badId = DB::table('lands')->insertGetId([
        'user_id' => $farmer->id,
        'name' => 'Legacy Invalid',
        'area_size' => 'tidak diketahui',
        'location' => 'Subang',
        'qr_code_text' => 'AGRI-LAND-LEG00002',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration = require database_path('migrations/2026_12_01_153545_convert_area_size_to_decimal_in_lands_table.php');
    $migration->up();

    expect((float) DB::table('lands')->where('id', $hectareId)->value('area_size'))->toBe(5000.0);
    expect((float) DB::table('lands')->where('id', $badId)->value('area_size'))->toBe(0.0);
    Log::shouldHaveReceived('warning')->atLeast()->once();
});

test('manual schedule without crop saves, renders Umum safely, and deleting crop sets crop_id null', function () {
    $farmer = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();
    $crop = Crop::create([
        'name' => 'Komoditas Sementara',
        'category' => 'Sayuran',
        'estimated_harvest_days' => 45,
        'planting_guide' => 'Panduan sementara',
    ]);

    // Manual schedule with no crop
    Livewire::actingAs($farmer)
        ->test(ScheduleManager::class)
        ->set('crop_id', null)
        ->set('land_id', null)
        ->set('activity_name', 'Perbaikan Pagar Kebun')
        ->set('custom_date', now()->format('Y-m-d'))
        ->call('addManualSchedule')
        ->assertHasNoErrors();

    $this->actingAs($farmer)->get(route('schedules.index'))->assertOk()->assertSee('Perbaikan Pagar Kebun')->assertSee('Umum');
    $this->actingAs($farmer)->get(route('dashboard'))->assertOk()->assertSee('Perbaikan Pagar Kebun')->assertSee('Umum');
    $this->actingAs($admin)->get(route('admin.users.show', $farmer))->assertOk()->assertSee('Perbaikan Pagar Kebun')->assertSee('Umum');

    // Deleting a crop nulls schedules.crop_id instead of deleting the schedule
    $linkedSchedule = Schedule::create([
        'user_id' => $farmer->id,
        'crop_id' => $crop->id,
        'activity_name' => 'Pemupukan Awal',
        'scheduled_date' => now()->format('Y-m-d'),
        'status' => 'pending',
    ]);

    // Force-deleting a crop nulls schedules.crop_id via DB nullOnDelete instead of deleting the schedule
    $crop->forceDelete();

    expect($linkedSchedule->fresh())->not->toBeNull();
    expect($linkedSchedule->fresh()->crop_id)->toBeNull();
});

test('downloadQr allows owner and admin but returns 403 for other farmers', function () {
    $owner = User::factory()->user()->create();
    $otherFarmer = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $land = Land::create([
        'user_id' => $owner->id,
        'name' => 'Lahan QR Tes',
        'area_size' => 1200,
        'location' => 'Garut',
        'qr_code_text' => 'AGRI-LAND-QRTEST01',
    ]);

    $this->actingAs($owner)->get(route('lands.qr-download', $land))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml');

    $this->actingAs($admin)->get(route('lands.qr-download', $land))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml');

    $this->actingAs($otherFarmer)->get(route('lands.qr-download', $land))
        ->assertForbidden();
});

test('all registered admin GET routes return non-500 responses and dead resource routes are excluded', function () {
    $admin = User::factory()->admin()->create();
    $farmer = User::factory()->user()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Cabai Route Walk'],
        ['category' => 'Sayuran', 'estimated_harvest_days' => 90, 'planting_guide' => 'Panduan']
    );
    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Lahan Route Walk',
        'area_size' => 1000,
        'location' => 'Bogor',
        'qr_code_text' => 'AGRI-LAND-WALK0001',
    ]);
    $schedule = Schedule::create([
        'user_id' => $farmer->id,
        'crop_id' => $crop->id,
        'land_id' => $land->id,
        'activity_name' => 'Penyiraman Route Walk',
        'scheduled_date' => now()->format('Y-m-d'),
        'status' => 'pending',
    ]);
    $transaction = Transaction::create([
        'user_id' => $farmer->id,
        'type' => 'income',
        'category' => 'Penjualan Hasil Panen',
        'amount' => 500000,
        'transaction_date' => now()->format('Y-m-d'),
    ]);

    expect(Route::has('admin.crops.show'))->toBeFalse();
    expect(Route::has('admin.lands.show'))->toBeFalse();
    expect(Route::has('admin.lands.create'))->toBeFalse();
    expect(Route::has('admin.lands.edit'))->toBeFalse();

    $paramValues = [
        'user' => $farmer->id,
        'crop' => $crop->id,
        'land' => $land->id,
        'schedule' => $schedule->id,
        'transaction' => $transaction->id,
    ];

    $checkedCount = 0;

    foreach (Route::getRoutes() as $route) {
        $name = $route->getName();
        if (! $name || ! str_starts_with($name, 'admin.')) {
            continue;
        }

        if (! in_array('GET', $route->methods(), true)) {
            continue;
        }

        $params = [];
        foreach ($route->parameterNames() as $paramName) {
            if (array_key_exists($paramName, $paramValues)) {
                $params[$paramName] = $paramValues[$paramName];
            }
        }

        $response = $this->actingAs($admin)->get(route($name, $params));
        expect($response->getStatusCode())->toBeLessThan(500, "Admin route [{$name}] returned {$response->getStatusCode()}");
        expect($response->getStatusCode())->toBe(200, "Admin route [{$name}] did not return 200");
        $checkedCount++;
    }

    expect($checkedCount)->toBeGreaterThanOrEqual(10);
});

test('schedule manager handles invalid planting_date gracefully with validation error instead of 500', function () {
    $farmer = User::factory()->user()->create();
    $crop = Crop::firstOrCreate(
        ['name' => 'Tomat Tanggal Invalid'],
        ['category' => 'Sayuran', 'estimated_harvest_days' => 70, 'planting_guide' => 'Panduan']
    );

    Livewire::actingAs($farmer)
        ->test(ScheduleManager::class)
        ->set('crop_id', $crop->id)
        ->set('planting_date', 'bukan-tanggal-valid')
        ->assertOk()
        ->assertHasErrors(['planting_date'])
        ->call('generateSchedules')
        ->assertHasErrors(['planting_date']);
});
