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
        Schema::table('crops', function (Blueprint $table) {
            $table->decimal('seeds_per_hectare', 12, 2)->nullable()->after('estimated_harvest_days');
            $table->string('seed_unit', 50)->nullable()->after('seeds_per_hectare');
            $table->decimal('urea_kg_per_hectare', 10, 2)->nullable()->after('seed_unit');
            $table->decimal('npk_kg_per_hectare', 10, 2)->nullable()->after('urea_kg_per_hectare');
            $table->decimal('organic_kg_per_hectare', 10, 2)->nullable()->after('npk_kg_per_hectare');
            $table->decimal('expected_yield_kg_per_hectare', 12, 2)->nullable()->after('organic_kg_per_hectare');
            $table->string('yield_unit', 50)->nullable()->after('expected_yield_kg_per_hectare');
            $table->decimal('estimated_price_per_kg', 12, 2)->nullable()->after('yield_unit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('crops', function (Blueprint $table) {
            $table->dropColumn([
                'seeds_per_hectare',
                'seed_unit',
                'urea_kg_per_hectare',
                'npk_kg_per_hectare',
                'organic_kg_per_hectare',
                'expected_yield_kg_per_hectare',
                'yield_unit',
                'estimated_price_per_kg',
            ]);
        });
    }
};
