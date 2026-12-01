<?php

use App\Livewire\CropManager;
use App\Livewire\FarmCalculator;
use App\Models\Crop;
use App\Models\Land;
use App\Models\User;
use Database\Seeders\CropSeeder;
use Livewire\Livewire;

test('farm calculator computes from seeded crop columns including tomato reference and revenue estimate', function () {
    $this->seed(CropSeeder::class);
    $farmer = User::factory()->user()->create();
    $tomato = Crop::where('name', 'Tomat')->firstOrFail();

    Livewire::actingAs($farmer)
        ->test(FarmCalculator::class, ['cropId' => $tomato->id, 'area' => 1000])
        ->assertSee('2.000 Batang')
        ->assertSee('2.500 Kg Buah')
        ->assertSee('Rp 25.000.000');
});

test('farm calculator uses generic fallback when agronomy columns are null and omits revenue without price', function () {
    $farmer = User::factory()->user()->create();
    $customCrop = Crop::create([
        'name' => 'Tanaman Baru Generik',
        'category' => 'Eksperimental',
        'estimated_harvest_days' => 80,
        'planting_guide' => 'Panduan dasar',
    ]);

    Livewire::actingAs($farmer)
        ->test(FarmCalculator::class, ['cropId' => $customCrop->id, 'area' => 1000])
        ->assertSee('1.500 Bibit / Benih')
        ->assertSee('1.000 Kg Hasil Panen')
        ->assertDontSee('Estimasi Potensi Pendapatan Panen');
});

test('admin can edit crop agronomy columns and farm calculator reflects changes immediately', function () {
    $admin = User::factory()->admin()->create();
    $farmer = User::factory()->user()->create();

    Livewire::actingAs($admin)
        ->test(CropManager::class, ['isAdmin' => true])
        ->set('name', 'Stroberi Dataran Tinggi')
        ->set('category', 'Buah')
        ->set('estimated_harvest_days', 90)
        ->set('planting_guide', 'Gunakan mulsa plastik.')
        ->set('seeds_per_hectare', 40000)
        ->set('seed_unit', 'Bibit')
        ->set('urea_kg_per_hectare', 150)
        ->set('npk_kg_per_hectare', 350)
        ->set('organic_kg_per_hectare', 2000)
        ->set('expected_yield_kg_per_hectare', 15000)
        ->set('yield_unit', 'Kg Stroberi')
        ->set('estimated_price_per_kg', 40000)
        ->call('saveCrop')
        ->assertHasNoErrors();

    $crop = Crop::where('name', 'Stroberi Dataran Tinggi')->firstOrFail();

    Livewire::actingAs($farmer)
        ->test(FarmCalculator::class, ['cropId' => $crop->id, 'area' => 1000])
        ->assertSee('4.000 Bibit')
        ->assertSee('1.500 Kg Stroberi')
        ->assertSee('Rp 60.000.000');

    // Admin controller update also updates agronomy parameters
    $this->actingAs($admin)
        ->put(route('admin.crops.update', $crop), [
            'name' => 'Stroberi Dataran Tinggi',
            'category' => 'Buah',
            'estimated_harvest_days' => 95,
            'planting_guide' => 'Diperbarui',
            'seeds_per_hectare' => 50000,
            'seed_unit' => 'Bibit',
            'expected_yield_kg_per_hectare' => 16000,
            'yield_unit' => 'Kg Stroberi',
            'estimated_price_per_kg' => 45000,
        ])
        ->assertRedirect(route('admin.crops.index'));

    expect($crop->fresh()->seeds_per_hectare)->toBe(50000.0);
});

test('setAreaFromLand preserves decimal and integer values and ignores foreign farmer lands', function () {
    $farmer = User::factory()->user()->create();
    $otherFarmer = User::factory()->user()->create();
    $crop = Crop::create([
        'name' => 'Tomat Desimal',
        'category' => 'Sayuran',
        'estimated_harvest_days' => 70,
    ]);

    $decimalLand = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Petak 100.5',
        'area_size' => 100.5,
        'location' => 'Bogor',
        'qr_code_text' => 'AGRI-LAND-DEC10050',
    ]);

    $integerLand = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Petak 1500.00',
        'area_size' => 1500.00,
        'location' => 'Bogor',
        'qr_code_text' => 'AGRI-LAND-INT15000',
    ]);

    $foreignLand = Land::create([
        'user_id' => $otherFarmer->id,
        'name' => 'Petak Asing',
        'area_size' => 9999,
        'location' => 'Garut',
        'qr_code_text' => 'AGRI-LAND-FOREIGN9',
    ]);

    Livewire::actingAs($farmer)
        ->test(FarmCalculator::class, ['cropId' => $crop->id, 'area' => 1000])
        ->call('setAreaFromLand', $decimalLand->id)
        ->assertSet('areaM2', 100.5)
        ->call('setAreaFromLand', $integerLand->id)
        ->assertSet('areaM2', 1500.0)
        ->call('setAreaFromLand', $foreignLand->id)
        ->assertSet('areaM2', 1500.0);
});

test('farm calculator validates areaM2 when empty or non-positive and shows helpful empty state', function () {
    $farmer = User::factory()->user()->create();
    $crop = Crop::create([
        'name' => 'Cabai Validasi',
        'category' => 'Sayuran',
        'estimated_harvest_days' => 90,
    ]);

    Livewire::actingAs($farmer)
        ->test(FarmCalculator::class, ['cropId' => $crop->id, 'area' => 1000])
        ->set('areaM2', 0)
        ->assertHasErrors(['areaM2'])
        ->assertSee('Masukkan luas lahan lebih dari 0 m²')
        ->set('areaM2', -25)
        ->assertHasErrors(['areaM2'])
        ->set('areaM2', null)
        ->assertHasErrors(['areaM2']);

    expect(class_exists('App\\Http\\Controllers\\CalculatorController'))->toBeFalse();
});
