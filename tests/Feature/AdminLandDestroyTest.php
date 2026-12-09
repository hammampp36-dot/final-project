<?php

use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\Harvest;
use App\Models\Land;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('guest cannot delete land via admin route', function () {
    $farmer = User::factory()->user()->create();
    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Lahan Guest Guard',
        'area_size' => 1500,
        'location' => 'Blok A',
        'qr_code_text' => 'LAND-GUEST-GUARD',
    ]);

    $this->delete(route('admin.lands.destroy', $land))
        ->assertRedirect(route('login'));

    $this->assertDatabaseHas('lands', [
        'id' => $land->id,
        'deleted_at' => null,
    ]);
    expect(AuditLog::where('auditable_type', Land::class)->where('auditable_id', $land->id)->exists())->toBeFalse();
});

test('normal user receives 403 when attempting to delete land via admin route and policy denies non-owner', function () {
    $owner = User::factory()->user()->create();
    $otherFarmer = User::factory()->user()->create();
    $land = Land::create([
        'user_id' => $owner->id,
        'name' => 'Lahan Milik Petani',
        'area_size' => 2000,
        'location' => 'Blok B',
        'qr_code_text' => 'LAND-OWNER-B',
    ]);

    expect(Gate::forUser($otherFarmer)->denies('delete', $land))->toBeTrue();

    $this->actingAs($otherFarmer)
        ->delete(route('admin.lands.destroy', $land))
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('admin.lands.destroy', $land))
        ->assertForbidden();

    $this->assertDatabaseHas('lands', [
        'id' => $land->id,
        'deleted_at' => null,
    ]);
    expect(AuditLog::where('auditable_type', Land::class)->where('auditable_id', $land->id)->exists())->toBeFalse();
});

test('admin can delete land via LandPolicy and deletion is recorded in audit_logs', function () {
    $admin = User::factory()->admin()->create();
    $farmer = User::factory()->user()->create();
    $land = Land::create([
        'user_id' => $farmer->id,
        'name' => 'Lahan Audit Hapus',
        'area_size' => 3250.5,
        'location' => 'Blok C Utara',
        'qr_code_text' => 'LAND-AUDIT-C',
    ]);
    $crop = Crop::create([
        'name' => 'Padi Uji SoftDelete',
        'category' => 'Pangan',
        'planting_guide' => 'Panduan uji soft delete.',
        'estimated_harvest_days' => 110,
    ]);
    $schedule = Schedule::create([
        'user_id' => $farmer->id,
        'land_id' => $land->id,
        'crop_id' => $crop->id,
        'activity_name' => 'Pemupukan Lahan Uji',
        'scheduled_date' => now()->addDays(2)->format('Y-m-d'),
        'status' => 'pending',
    ]);
    $harvest = Harvest::create([
        'user_id' => $farmer->id,
        'land_id' => $land->id,
        'crop_id' => $crop->id,
        'harvest_date' => now()->format('Y-m-d'),
        'actual_yield_kg' => 500,
        'yield_unit' => 'kg',
        'selling_price_per_kg' => 6000,
        'total_revenue' => 3000000,
    ]);

    expect(Gate::forUser($admin)->allows('delete', $land))->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('admin.lands.destroy', $land), [
            'reason' => 'Duplikasi pencatatan petak lahan',
        ])
        ->assertRedirect(route('admin.lands.index'))
        ->assertSessionHas('success');

    $this->assertSoftDeleted('lands', ['id' => $land->id]);
    expect(Land::find($land->id))->toBeNull();
    expect(Land::withTrashed()->find($land->id))->not->toBeNull();
    expect($schedule->fresh()->land?->name)->toBe('Lahan Audit Hapus');
    expect($harvest->fresh()->land?->name)->toBe('Lahan Audit Hapus');

    $auditLog = AuditLog::where('auditable_type', Land::class)
        ->where('auditable_id', $land->id)
        ->first();

    expect($auditLog)->not->toBeNull()
        ->and($auditLog->actor_id)->toBe($admin->id)
        ->and($auditLog->action)->toBe('deleted')
        ->and($auditLog->reason)->toBe('Duplikasi pencatatan petak lahan')
        ->and($auditLog->old_values['name'] ?? null)->toBe('Lahan Audit Hapus')
        ->and($auditLog->old_values['location'] ?? null)->toBe('Blok C Utara')
        ->and($auditLog->new_values)->toBeNull();
});
