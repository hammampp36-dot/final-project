<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const UNIQUE_INDEX = 'crops_active_name_unique';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('crops') || ! Schema::hasColumn('crops', 'deleted_at')) {
            return;
        }

        // Stored generated column + unique index enforces active-only uniqueness on MySQL/MariaDB
        // where UNIQUE(name, deleted_at) treats NULL values as distinct.
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // Deduplicate any existing active rows sharing the same name before adding the unique index.
        $duplicateNames = DB::table('crops')
            ->select('name')
            ->whereNull('deleted_at')
            ->groupBy('name')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('name');

        foreach ($duplicateNames as $duplicateName) {
            $rows = DB::table('crops')
                ->where('name', $duplicateName)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->get();

            foreach ($rows->skip(1) as $row) {
                $renamed = $row->name.' (#'.$row->id.')';
                Log::warning('Renamed duplicate active crop name before adding active_name unique index.', [
                    'crop_id' => $row->id,
                    'old_name' => $row->name,
                    'new_name' => $renamed,
                ]);
                DB::table('crops')->where('id', $row->id)->update(['name' => $renamed]);
            }
        }

        if (! Schema::hasColumn('crops', 'active_name')) {
            DB::statement(
                'ALTER TABLE `crops` ADD COLUMN `active_name` VARCHAR(255) GENERATED ALWAYS AS (IF(`deleted_at` IS NULL, `name`, NULL)) STORED AFTER `name`'
            );
        }

        if (! $this->hasIndex(self::UNIQUE_INDEX)) {
            Schema::table('crops', function (Blueprint $table): void {
                $table->unique('active_name', self::UNIQUE_INDEX);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('crops')) {
            return;
        }

        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        if ($this->hasIndex(self::UNIQUE_INDEX)) {
            Schema::table('crops', function (Blueprint $table): void {
                $table->dropUnique(self::UNIQUE_INDEX);
            });
        }

        if (Schema::hasColumn('crops', 'active_name')) {
            Schema::table('crops', function (Blueprint $table): void {
                $table->dropColumn('active_name');
            });
        }
    }

    private function hasIndex(string $indexName): bool
    {
        foreach (Schema::getIndexes('crops') as $index) {
            if (($index['name'] ?? null) === $indexName) {
                return true;
            }
        }

        return false;
    }
};
