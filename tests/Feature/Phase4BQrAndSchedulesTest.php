<?php

use App\Livewire\LandManager;
use App\Livewire\ScheduleManager;
use App\Models\Crop;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\User;
use App\Services\ScheduleGenerator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

test('both controller and livewire land creation embed the land detail deep-link URL as qr_code_text', function () {
    $farmer = User::factory()->user()->create();

    $this->actingAs($farmer)->post(route('lands.store'), [
        'name' => 'Lahan Controller DeepLink',
        'area_size' => 1200,
        'location' => 'Bogor',
    ])->assertRedirect();

    $controllerLand = Land::where('name', 'Lahan Controller DeepLink')->firstOrFail();
    expect($controllerLand->qr_code_text)->toBe(route('lands.show', $controllerLand));

    Livewire::actingAs($farmer)
        ->test(LandManager::class)
        ->set('name', 'Lahan Livewire DeepLink')
        ->set('area_size', 1800)
        ->set('location', 'Garut')
        ->call('saveLand')
        ->assertHasNoErrors();

    $livewireLand = Land::where('name', 'Lahan Livewire DeepLink')->firstOrFail();
    expect($livewireLand->qr_code_text)->toBe(route('lands.show', $livewireLand));
});

test('lands scan escapes LIKE wildcards, returns multiple matches, and bundles camera scanner asset', function () {
    $farmer = User::factory()->user()->create();

    $land1 = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Blok Utara A',
        'area_size' => 1000,
        'location' => 'Lembang',
        'qr_code_text' => 'pending',
    ]);
    $land1->update(['qr_code_text' => Land::qrDeepLink($land1)]);

    $land2 = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Blok Utara B',
        'area_size' => 1500,
        'location' => 'Lembang',
        'qr_code_text' => 'pending',
    ]);
    $land2->update(['qr_code_text' => Land::qrDeepLink($land2)]);

    // Multiple matches returned when searching shared keyword
    $this->actingAs($farmer)
        ->get(route('lands.scan', ['code' => 'Blok Utara']))
        ->assertOk()
        ->assertSee('Ditemukan 2 Lahan Cocok')
        ->assertSee('Blok Utara A')
        ->assertSee('Blok Utara B')
        ->assertSee('qr-start-btn', false);

    // Search by full deep link URL matches exact land
    $this->actingAs($farmer)
        ->get(route('lands.scan', ['code' => $land2->qr_code_text]))
        ->assertOk()
        ->assertSee('Blok Utara B')
        ->assertDontSee('Blok Utara A');

    // Wildcards % and _ are escaped and do NOT return all lands
    $this->actingAs($farmer)
        ->get(route('lands.scan', ['code' => '%']))
        ->assertOk()
        ->assertDontSee('Blok Utara A')
        ->assertDontSee('Blok Utara B');

    $this->actingAs($farmer)
        ->get(route('lands.scan', ['code' => '____________']))
        ->assertOk()
        ->assertDontSee('Blok Utara A');

    // Verify Vite manifest includes qr-scanner bundle
    $manifest = json_decode(File::get(public_path('build/manifest.json')), true);
    expect($manifest)->toHaveKey('resources/js/qr-scanner.js');
    expect(File::exists(public_path('build/'.$manifest['resources/js/qr-scanner.js']['file'])))->toBeTrue();
});

test('schedule generator scales short crops (25-30 days) without scheduling tasks past harvest', function (int $harvestDays) {
    $generator = app(ScheduleGenerator::class);
    $farmer = User::factory()->user()->create();
    $shortCrop = Crop::create([
        'name' => "Sayur Singkat {$harvestDays} Hari",
        'category' => 'Sayuran Daun',
        'estimated_harvest_days' => $harvestDays,
        'planting_guide' => 'Panen cepat',
    ]);
    $start = Carbon::parse('2026-12-01');

    $created = $generator->generate($farmer, $shortCrop, $start);

    expect($created->count())->toBe(5); // days 0, 1, 7, 14, harvestDays
    expect($created->pluck('activity_name')->implode(' '))->not->toContain('Pembungaan');

    $maxDate = $start->copy()->addDays($harvestDays);
    foreach ($created as $schedule) {
        expect($schedule->scheduled_date->lessThanOrEqualTo($maxDate))->toBeTrue();
    }
    expect($created->last()->scheduled_date->format('Y-m-d'))->toBe($maxDate->format('Y-m-d'));
})->with([25, 30]);

test('schedule generator builds full stages for long crops (>= 60 days) consistently across manager and controller', function () {
    $farmerA = User::factory()->user()->create();
    $farmerB = User::factory()->user()->create();
    $longCrop = Crop::create([
        'name' => 'Cabai Panjang 90 Hari',
        'category' => 'Sayuran',
        'estimated_harvest_days' => 90,
        'planting_guide' => 'Panduan lengkap',
    ]);
    $startDate = '2026-12-01';

    Livewire::actingAs($farmerA)
        ->test(ScheduleManager::class)
        ->set('crop_id', $longCrop->id)
        ->set('planting_date', $startDate)
        ->call('generateSchedules')
        ->assertHasNoErrors();

    $this->actingAs($farmerB)
        ->post(route('schedules.store'), [
            'crop_id' => $longCrop->id,
            'planting_date' => $startDate,
        ])
        ->assertRedirect(route('schedules.index'));

    $schedulesA = Schedule::where('user_id', $farmerA->id)->orderBy('scheduled_date')->get();
    $schedulesB = Schedule::where('user_id', $farmerB->id)->orderBy('scheduled_date')->get();

    expect($schedulesA->count())->toBe(8);
    expect($schedulesB->count())->toBe(8);
    expect($schedulesA->pluck('activity_name')->all())->toBe($schedulesB->pluck('activity_name')->all());
    expect($schedulesA->last()->scheduled_date->format('Y-m-d'))->toBe('2027-03-01');
});

test('schedule manager today tab matches rows stored with an explicit time component', function () {
    $farmer = User::factory()->user()->create();

    DB::table('schedules')->insert([
        'user_id' => $farmer->id,
        'crop_id' => null,
        'land_id' => null,
        'activity_name' => 'Agenda Dengan Komponen Waktu',
        'scheduled_date' => today()->format('Y-m-d').' 14:35:00',
        'status' => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Livewire::actingAs($farmer)
        ->test(ScheduleManager::class)
        ->assertViewHas('counts', fn (array $counts): bool => $counts['today'] === 1)
        ->set('activeTab', 'today')
        ->assertSee('Agenda Dengan Komponen Waktu');
});
