<?php

use App\Models\Crop;
use App\Models\Harvest;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\Transaction;
use App\Models\User;

test('admin routes display all farmers records while farmer routes stay scoped to authenticated user', function () {
    $admin = User::factory()->admin()->create(['name' => 'Admin Supervisi']);
    $farmerA = User::factory()->user()->create(['name' => 'Petani Alpha']);
    $farmerB = User::factory()->user()->create(['name' => 'Petani Beta']);

    $crop = Crop::create([
        'name' => 'Jagung Hibrida Global',
        'category' => 'Pangan',
        'planting_guide' => 'Panduan tanam jagung.',
        'estimated_harvest_days' => 95,
    ]);

    $landA = Land::create([
        'user_id' => $farmerA->id,
        'name' => 'Lahan Alpha Satu',
        'area_size' => 1200,
        'location' => 'Desa Alpha',
        'qr_code_text' => 'QR-ALPHA-1',
    ]);
    $landB = Land::create([
        'user_id' => $farmerB->id,
        'name' => 'Lahan Beta Dua',
        'area_size' => 2400,
        'location' => 'Desa Beta',
        'qr_code_text' => 'QR-BETA-2',
    ]);

    Schedule::create([
        'user_id' => $farmerA->id,
        'land_id' => $landA->id,
        'crop_id' => $crop->id,
        'activity_name' => 'Agenda Alpha Khusus',
        'scheduled_date' => now()->addDay()->format('Y-m-d'),
        'status' => 'pending',
    ]);
    Schedule::create([
        'user_id' => $farmerB->id,
        'land_id' => $landB->id,
        'crop_id' => $crop->id,
        'activity_name' => 'Agenda Beta Khusus',
        'scheduled_date' => now()->addDays(2)->format('Y-m-d'),
        'status' => 'pending',
    ]);

    Transaction::create([
        'user_id' => $farmerA->id,
        'type' => 'income',
        'category' => 'Penjualan Panen',
        'amount' => 1500000,
        'transaction_date' => now()->format('Y-m-d'),
        'description' => 'Kas Alpha Unik',
    ]);
    Transaction::create([
        'user_id' => $farmerB->id,
        'type' => 'expense',
        'category' => 'Pembelian Pupuk & Obat',
        'amount' => 450000,
        'transaction_date' => now()->format('Y-m-d'),
        'description' => 'Kas Beta Unik',
    ]);

    Harvest::create([
        'user_id' => $farmerA->id,
        'land_id' => $landA->id,
        'crop_id' => $crop->id,
        'harvest_date' => now()->format('Y-m-d'),
        'actual_yield_kg' => 300,
        'yield_unit' => 'Kg',
        'selling_price_per_kg' => 5000,
        'total_revenue' => 1500000,
        'notes' => 'Panen Alpha Unik',
    ]);
    Harvest::create([
        'user_id' => $farmerB->id,
        'land_id' => $landB->id,
        'crop_id' => $crop->id,
        'harvest_date' => now()->format('Y-m-d'),
        'actual_yield_kg' => 450,
        'yield_unit' => 'Kg',
        'selling_price_per_kg' => 5500,
        'total_revenue' => 2475000,
        'notes' => 'Panen Beta Unik',
    ]);

    // Admin sees both farmers' records and owner names on all 4 admin supervision routes
    $this->actingAs($admin)->get(route('admin.lands.index'))
        ->assertOk()
        ->assertSee('Lahan Alpha Satu')
        ->assertSee('Lahan Beta Dua')
        ->assertSee('Petani Alpha')
        ->assertSee('Petani Beta');

    $this->actingAs($admin)->get(route('admin.schedules.index'))
        ->assertOk()
        ->assertSee('Agenda Alpha Khusus')
        ->assertSee('Agenda Beta Khusus')
        ->assertSee('Petani Alpha')
        ->assertSee('Petani Beta');

    $this->actingAs($admin)->get(route('admin.transactions.index'))
        ->assertOk()
        ->assertSee('Kas Alpha Unik')
        ->assertSee('Kas Beta Unik')
        ->assertSee('Petani Alpha')
        ->assertSee('Petani Beta');

    $this->actingAs($admin)->get(route('admin.harvests.index'))
        ->assertOk()
        ->assertSee('Lahan Alpha Satu')
        ->assertSee('Lahan Beta Dua')
        ->assertSee('Petani Alpha')
        ->assertSee('Petani Beta');

    // Regular farmer sees only their own records on user routes
    $this->actingAs($farmerA)->get(route('lands.index'))
        ->assertOk()
        ->assertSee('Lahan Alpha Satu')
        ->assertDontSee('Lahan Beta Dua');

    $this->actingAs($farmerA)->get(route('schedules.index'))
        ->assertOk()
        ->assertSee('Agenda Alpha Khusus')
        ->assertDontSee('Agenda Beta Khusus');

    $this->actingAs($farmerA)->get(route('transactions.index'))
        ->assertOk()
        ->assertSee('Kas Alpha Unik')
        ->assertDontSee('Kas Beta Unik');

    $this->actingAs($farmerA)->get(route('harvests.index'))
        ->assertOk()
        ->assertSee('Lahan Alpha Satu')
        ->assertDontSee('Lahan Beta Dua');
});
