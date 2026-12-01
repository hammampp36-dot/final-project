<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['users', 'lands', 'crops', 'schedules', 'transactions'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        // Safely deduplicate any existing duplicate crop names before adding unique constraint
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
                ->get(['id', 'name']);

            foreach ($rows->skip(1) as $row) {
                $newName = $row->name.' (#'.$row->id.')';
                DB::table('crops')->where('id', $row->id)->update(['name' => $newName]);

                Log::warning('Renamed duplicate crop name before adding unique constraint.', [
                    'crop_id' => $row->id,
                    'old_name' => $row->name,
                    'new_name' => $newName,
                ]);
            }
        }

        Schema::table('crops', function (Blueprint $table) {
            $table->unique(['name', 'deleted_at'], 'crops_name_deleted_at_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('crops', function (Blueprint $table) {
            $table->dropUnique('crops_name_deleted_at_unique');
        });

        foreach (['transactions', 'schedules', 'crops', 'lands', 'users'] as $tableName) {
            if (Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
