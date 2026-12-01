<?php

use App\Livewire\CropManager;
use App\Livewire\LandManager;
use App\Livewire\ScheduleManager;
use App\Livewire\TransactionManager;
use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

test('all four livewire managers paginate results cleanly', function () {
    $farmer = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    for ($i = 1; $i <= 16; $i++) {
        Land::create([
            'user_id' => $farmer->id,
            'name' => "Petak Paginasi {$i}",
            'area_size' => 1000,
            'location' => 'Bogor',
            'qr_code_text' => "https://example.test/lands/{$i}",
        ]);

        Crop::create([
            'name' => "Komoditas Paginasi {$i}",
            'category' => 'Sayuran',
            'estimated_harvest_days' => 60,
            'planting_guide' => 'Panduan',
        ]);

        Schedule::create([
            'user_id' => $farmer->id,
            'activity_name' => "Agenda Paginasi {$i}",
            'scheduled_date' => now()->addDays($i)->format('Y-m-d'),
            'status' => 'pending',
        ]);

        Transaction::create([
            'user_id' => $farmer->id,
            'type' => 'income',
            'category' => 'Penjualan Hasil Panen',
            'amount' => 100000,
            'transaction_date' => now()->format('Y-m-d'),
        ]);
    }

    Livewire::actingAs($farmer)
        ->test(LandManager::class)
        ->assertViewHas('lands', fn ($p) => $p instanceof LengthAwarePaginator && $p->perPage() === 15 && $p->total() === 16);

    Livewire::actingAs($admin)
        ->test(CropManager::class, ['isAdmin' => true])
        ->assertViewHas('crops', fn ($p) => $p instanceof LengthAwarePaginator && $p->perPage() === 15 && $p->total() >= 16);

    Livewire::actingAs($farmer)
        ->test(ScheduleManager::class)
        ->assertViewHas('schedules', fn ($p) => $p instanceof LengthAwarePaginator && $p->perPage() === 15 && $p->total() === 16);

    Livewire::actingAs($farmer)
        ->test(TransactionManager::class)
        ->assertViewHas('transactions', fn ($p) => $p instanceof LengthAwarePaginator && $p->perPage() === 15 && $p->total() === 16);
});

test('soft deletes preserve deleted records and prevent cascade destruction of historical data', function () {
    $farmer = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Lahan Historis',
        'area_size' => 1000,
        'location' => 'Garut',
        'qr_code_text' => 'https://example.test/lands/99',
    ]);

    $crop = Crop::create([
        'name' => 'Tomat Historis',
        'category' => 'Sayuran',
        'estimated_harvest_days' => 70,
    ]);

    $schedule = Schedule::create([
        'user_id' => $farmer->id,
        'crop_id' => $crop->id,
        'land_id' => $land->id,
        'activity_name' => 'Agenda Historis',
        'scheduled_date' => now()->format('Y-m-d'),
        'status' => 'pending',
    ]);

    $transaction = Transaction::create([
        'user_id' => $farmer->id,
        'type' => 'income',
        'category' => 'Penjualan Hasil Panen',
        'amount' => 1250000,
        'transaction_date' => now()->format('Y-m-d'),
    ]);

    // Soft-deleting farmer via admin preserves historical transactions & schedules in DB
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $farmer))
        ->assertRedirect(route('admin.users.index'));

    expect(User::find($farmer->id))->toBeNull();
    expect(User::withTrashed()->find($farmer->id))->not->toBeNull();
    expect(Transaction::find($transaction->id))->not->toBeNull();
    expect(Schedule::find($schedule->id))->not->toBeNull();
    expect(Land::find($land->id))->not->toBeNull();
});

test('crop uniqueness blocks active duplicates but allows recreating a soft-deleted crop name', function () {
    $admin = User::factory()->admin()->create();

    $crop = Crop::create([
        'name' => 'Melon Unik',
        'category' => 'Buah',
        'estimated_harvest_days' => 65,
        'planting_guide' => 'Panduan awal',
    ]);

    // Active duplicate rejected by both Livewire and Controller
    Livewire::actingAs($admin)
        ->test(CropManager::class, ['isAdmin' => true])
        ->set('name', 'Melon Unik')
        ->set('category', 'Buah')
        ->set('estimated_harvest_days', 65)
        ->set('planting_guide', 'Duplikat')
        ->call('saveCrop')
        ->assertHasErrors(['name']);

    $this->actingAs($admin)
        ->post(route('admin.crops.store'), [
            'name' => 'Melon Unik',
            'category' => 'Buah',
            'estimated_harvest_days' => 65,
            'planting_guide' => 'Duplikat',
        ])
        ->assertSessionHasErrors(['name']);

    // Soft-delete old crop -> recreating the same name succeeds
    $crop->delete();
    expect(Crop::withTrashed()->find($crop->id))->not->toBeNull();

    $this->actingAs($admin)
        ->post(route('admin.crops.store'), [
            'name' => 'Melon Unik',
            'category' => 'Buah',
            'estimated_harvest_days' => 70,
            'planting_guide' => 'Panduan versi baru',
        ])
        ->assertRedirect(route('admin.crops.index'));

    expect(Crop::where('name', 'Melon Unik')->count())->toBe(1);
    expect(Crop::withTrashed()->where('name', 'Melon Unik')->count())->toBe(2);
});

test('audit log row is written when an admin deletes or updates a financial transaction', function () {
    $farmer = User::factory()->user()->create();
    $admin = User::factory()->admin()->create();

    $transaction = Transaction::create([
        'user_id' => $farmer->id,
        'type' => 'expense',
        'category' => 'Pembelian Pupuk & Obat',
        'amount' => 350000,
        'transaction_date' => now()->format('Y-m-d'),
        'description' => 'Salah nominal input',
    ]);

    // Updating writes an 'updated' audit log
    $this->actingAs($admin);
    $transaction->auditReason = 'Koreksi nominal audit';
    $transaction->update(['amount' => 300000]);

    $updateLog = AuditLog::where('action', 'updated')
        ->where('auditable_type', Transaction::class)
        ->where('auditable_id', $transaction->id)
        ->first();

    expect($updateLog)->not->toBeNull();
    expect($updateLog->actor_id)->toBe($admin->id);
    expect($updateLog->reason)->toBe('Koreksi nominal audit');

    // Deleting via TransactionManager soft-deletes transaction and writes a 'deleted' audit log
    Livewire::actingAs($admin)
        ->test(TransactionManager::class, ['isAdmin' => true])
        ->call('deleteTransaction', $transaction->id)
        ->assertHasNoErrors();

    expect(Transaction::find($transaction->id))->toBeNull();
    expect(Transaction::withTrashed()->find($transaction->id))->not->toBeNull();

    $deleteLog = AuditLog::where('action', 'deleted')
        ->where('auditable_type', Transaction::class)
        ->where('auditable_id', $transaction->id)
        ->first();

    expect($deleteLog)->not->toBeNull();
    expect($deleteLog->actor_id)->toBe($admin->id);
    expect($deleteLog->old_values['category'])->toBe('Pembelian Pupuk & Obat');
});

test('crop master list is cached and automatically invalidated on create, update, and delete', function () {
    Cache::flush();

    $crop = Crop::create([
        'name' => 'Bayam Cache Test',
        'category' => 'Sayuran Daun',
        'estimated_harvest_days' => 25,
    ]);

    expect(Cache::has(Crop::MASTER_LIST_CACHE_KEY))->toBeFalse();

    $list = Crop::cachedMasterList();
    expect(Cache::has(Crop::MASTER_LIST_CACHE_KEY))->toBeTrue();
    expect($list->pluck('name'))->toContain('Bayam Cache Test');

    // Update invalidates cache
    $crop->update(['name' => 'Bayam Merah Cache']);
    expect(Cache::has(Crop::MASTER_LIST_CACHE_KEY))->toBeFalse();
    expect(Crop::cachedMasterList()->pluck('name'))->toContain('Bayam Merah Cache');

    // Delete invalidates cache
    $crop->delete();
    expect(Cache::has(Crop::MASTER_LIST_CACHE_KEY))->toBeFalse();
    expect(Crop::cachedMasterList()->pluck('name'))->not->toContain('Bayam Merah Cache');
});

test('dashboard and admin user detail avoid QrCode::generate inside loops and use compact aggregate queries', function () {
    expect(File::get(resource_path('views/dashboard.blade.php')))->not->toContain('QrCode::size');
    expect(File::get(resource_path('views/admin/users/show.blade.php')))->not->toContain('QrCode::size');

    $farmer = User::factory()->user()->create();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->actingAs($farmer)->get(route('dashboard'))->assertOk();
    $dashboardQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Consolidated aggregates keep dashboard queries well below the old 9+ count
    expect($dashboardQueries)->toBeLessThanOrEqual(7);
});
