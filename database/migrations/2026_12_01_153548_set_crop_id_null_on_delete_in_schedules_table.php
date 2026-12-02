<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('schedules') || ! Schema::hasColumn('schedules', 'crop_id')) {
            return;
        }

        $cropForeignKeys = $this->cropForeignKeys();
        $hasNullOnDeleteFk = false;

        foreach ($cropForeignKeys as $fk) {
            $isNullOnDelete = strtolower((string) ($fk['on_delete'] ?? '')) === 'set null'
                && ($fk['foreign_table'] ?? null) === 'crops';

            if ($isNullOnDelete && ! $hasNullOnDeleteFk) {
                $hasNullOnDeleteFk = true;

                continue;
            }

            Schema::table('schedules', function (Blueprint $table) use ($fk): void {
                if (! empty($fk['name'])) {
                    $table->dropForeign($fk['name']);
                } else {
                    $table->dropForeign(['crop_id']);
                }
            });
        }

        Schema::table('schedules', function (Blueprint $table): void {
            $table->unsignedBigInteger('crop_id')->nullable()->change();
        });

        if (! $hasNullOnDeleteFk && $this->cropForeignKeys() === []) {
            Schema::table('schedules', function (Blueprint $table): void {
                $table->foreign('crop_id')->references('id')->on('crops')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('schedules') || ! Schema::hasColumn('schedules', 'crop_id')) {
            return;
        }

        $cropForeignKeys = $this->cropForeignKeys();

        foreach ($cropForeignKeys as $fk) {
            Schema::table('schedules', function (Blueprint $table) use ($fk): void {
                if (! empty($fk['name'])) {
                    $table->dropForeign($fk['name']);
                } else {
                    $table->dropForeign(['crop_id']);
                }
            });
        }

        if ($this->cropForeignKeys() === []) {
            Schema::table('schedules', function (Blueprint $table): void {
                $table->foreign('crop_id')->references('id')->on('crops')->cascadeOnDelete();
            });
        }
    }

    /**
     * Find all foreign keys on schedules.crop_id.
     *
     * @return list<array<string, mixed>>
     */
    private function cropForeignKeys(): array
    {
        return array_values(array_filter(
            Schema::getForeignKeys('schedules'),
            static fn (array $fk): bool => ($fk['columns'] ?? []) === ['crop_id']
        ));
    }
};
