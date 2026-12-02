<?php

use App\Livewire\CropManager;
use App\Models\Crop;
use App\Models\User;
use Livewire\Livewire;

test('application-level crop uniqueness rejects two active identical names but allows recreating after soft delete', function () {
    $admin = User::factory()->admin()->create();

    // 1. Create active crop via CropManager
    Livewire::actingAs($admin)
        ->test(CropManager::class, ['isAdmin' => true])
        ->set('name', 'Melon Golden Unik')
        ->set('category', 'Buah')
        ->set('estimated_harvest_days', 70)
        ->set('planting_guide', 'Siram rutin pagi dan sore.')
        ->call('saveCrop')
        ->assertHasNoErrors();

    $firstCrop = Crop::where('name', 'Melon Golden Unik')->firstOrFail();

    // 2. Second active crop with the same name is rejected in both CropManager and AdminCropController
    Livewire::actingAs($admin)
        ->test(CropManager::class, ['isAdmin' => true])
        ->set('name', 'Melon Golden Unik')
        ->set('category', 'Buah')
        ->set('estimated_harvest_days', 75)
        ->set('planting_guide', 'Duplikat aktif.')
        ->call('saveCrop')
        ->assertHasErrors(['name']);

    $this->actingAs($admin)
        ->post(route('admin.crops.store'), [
            'name' => 'Melon Golden Unik',
            'category' => 'Buah',
            'estimated_harvest_days' => 75,
            'planting_guide' => 'Duplikat via controller.',
        ])
        ->assertSessionHasErrors(['name']);

    // 3. Soft-delete the first crop
    $firstCrop->delete();
    $this->assertSoftDeleted('crops', ['id' => $firstCrop->id]);

    // 4. Re-creating the exact same name is now allowed
    Livewire::actingAs($admin)
        ->test(CropManager::class, ['isAdmin' => true])
        ->set('name', 'Melon Golden Unik')
        ->set('category', 'Buah')
        ->set('estimated_harvest_days', 72)
        ->set('planting_guide', 'Versi baru setelah soft-delete.')
        ->call('saveCrop')
        ->assertHasNoErrors();

    expect(Crop::where('name', 'Melon Golden Unik')->count())->toBe(1);
    expect(Crop::withTrashed()->where('name', 'Melon Golden Unik')->count())->toBe(2);
});

test('active_name mysql migration skips safely on sqlite without throwing', function () {
    $migration = require database_path('migrations/2026_12_02_011358_add_active_name_unique_index_to_crops_table.php');

    $migration->up();
    $migration->down();

    expect(true)->toBeTrue();
});

test('admin transactions page renders exactly one csv export button plus one excel and one pdf button', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)
        ->get(route('admin.transactions.index'))
        ->assertOk()
        ->getContent();

    $csvUrl = route('admin.transactions.export');
    $excelUrl = route('admin.transactions.export.excel');
    $pdfUrl = route('admin.transactions.export.pdf');

    expect(substr_count($html, 'href="'.$csvUrl.'"'))->toBe(1);
    expect(substr_count($html, 'href="'.$excelUrl.'"'))->toBe(1);
    expect(substr_count($html, 'href="'.$pdfUrl.'"'))->toBe(1);
});
