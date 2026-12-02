<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

test('both crop_id migrations run without exception on a schema where schedules.crop_id is already nullable', function () {
    $firstMigration = require database_path('migrations/2026_11_30_133229_make_crop_id_nullable_in_schedules_table.php');
    $secondMigration = require database_path('migrations/2026_12_01_153548_set_crop_id_null_on_delete_in_schedules_table.php');

    // In RefreshDatabase, schedules.crop_id is already nullable with a nullOnDelete FK.
    // Re-running both migrations in sequence must succeed without throwing any exception.
    $firstMigration->up();
    $secondMigration->up();

    // Running the newer migration a second time must also be idempotent.
    $secondMigration->up();

    $cropFks = array_values(array_filter(
        Schema::getForeignKeys('schedules'),
        static fn (array $fk): bool => ($fk['columns'] ?? []) === ['crop_id']
    ));

    expect($cropFks)->toHaveCount(1);
    expect(strtolower((string) ($cropFks[0]['on_delete'] ?? '')))->toBe('set null');
    expect($cropFks[0]['foreign_table'])->toBe('crops');
});

test('newer crop_id migration succeeds safely when schedules.crop_id is already nullable without an existing foreign key', function () {
    $secondMigration = require database_path('migrations/2026_12_01_153548_set_crop_id_null_on_delete_in_schedules_table.php');

    // Simulate a database where the crop_id foreign key was already dropped or never existed.
    Schema::table('schedules', function (Blueprint $table): void {
        $table->dropForeign(['crop_id']);
    });

    $beforeFks = array_values(array_filter(
        Schema::getForeignKeys('schedules'),
        static fn (array $fk): bool => ($fk['columns'] ?? []) === ['crop_id']
    ));
    expect($beforeFks)->toBeEmpty();

    $secondMigration->up();

    $afterFks = array_values(array_filter(
        Schema::getForeignKeys('schedules'),
        static fn (array $fk): bool => ($fk['columns'] ?? []) === ['crop_id']
    ));

    expect($afterFks)->toHaveCount(1);
    expect(strtolower((string) ($afterFks[0]['on_delete'] ?? '')))->toBe('set null');
});
