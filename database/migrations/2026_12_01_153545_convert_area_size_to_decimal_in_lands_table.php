<?php

use App\Models\Land;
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
        DB::table('lands')->select(['id', 'area_size'])->orderBy('id')->chunk(100, function ($lands): void {
            foreach ($lands as $land) {
                $parsed = Land::parseAreaSizeToM2($land->area_size);

                if ($parsed === null) {
                    Log::warning('Unable to parse legacy lands.area_size during decimal migration; defaulting to 0.00.', [
                        'land_id' => $land->id,
                        'raw_area_size' => $land->area_size,
                    ]);
                    $parsed = 0.00;
                }

                DB::table('lands')
                    ->where('id', $land->id)
                    ->update(['area_size' => number_format($parsed, 2, '.', '')]);
            }
        });

        Schema::table('lands', function (Blueprint $table) {
            $table->decimal('area_size', 12, 2)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lands', function (Blueprint $table) {
            $table->string('area_size')->change();
        });
    }
};
