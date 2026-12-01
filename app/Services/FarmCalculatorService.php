<?php

namespace App\Services;

use App\Models\Crop;

class FarmCalculatorService
{
    public const DEFAULT_SEEDS_PER_HECTARE = 15000.0;

    public const DEFAULT_SEED_UNIT = 'Bibit / Benih';

    public const DEFAULT_UREA_KG_PER_HECTARE = 200.0;

    public const DEFAULT_NPK_KG_PER_HECTARE = 300.0;

    public const DEFAULT_ORGANIC_KG_PER_HECTARE = 1500.0;

    public const DEFAULT_YIELD_KG_PER_HECTARE = 10000.0;

    public const DEFAULT_YIELD_UNIT = 'Kg Hasil Panen';

    /**
     * Calculate agronomic seed, fertilizer, expected yield, and optional gross revenue estimates.
     *
     * @return array{
     *     crop: Crop,
     *     area: float,
     *     seeds: string,
     *     urea_kg: float,
     *     npk_kg: float,
     *     organik_kg: float,
     *     harvest_yield: string,
     *     harvest_yield_kg: float,
     *     harvest_days: int,
     *     price_per_kg: float|null,
     *     estimated_revenue: float|null
     * }|null
     */
    public function calculate(?Crop $crop, ?float $areaM2): ?array
    {
        if (! $crop || $areaM2 === null || $areaM2 <= 0) {
            return null;
        }

        $hectares = $areaM2 / 10000.0;

        $seedsPerHa = $crop->seeds_per_hectare ?? self::DEFAULT_SEEDS_PER_HECTARE;
        $seedUnit = $crop->seed_unit ?: self::DEFAULT_SEED_UNIT;
        $rawSeeds = $seedsPerHa * $hectares;
        $seedDecimals = $rawSeeds < 100 && floor($rawSeeds) != $rawSeeds ? 1 : 0;
        $seedFormatted = number_format(
            $seedDecimals > 0 ? round($rawSeeds, 1) : (int) round($rawSeeds),
            $seedDecimals,
            ',',
            '.'
        ).' '.$seedUnit;

        $fertilizerUrea = round(($crop->urea_kg_per_hectare ?? self::DEFAULT_UREA_KG_PER_HECTARE) * $hectares, 1);
        $fertilizerNpk = round(($crop->npk_kg_per_hectare ?? self::DEFAULT_NPK_KG_PER_HECTARE) * $hectares, 1);
        $fertilizerOrganik = round(($crop->organic_kg_per_hectare ?? self::DEFAULT_ORGANIC_KG_PER_HECTARE) * $hectares, 1);

        $yieldPerHa = $crop->expected_yield_kg_per_hectare ?? self::DEFAULT_YIELD_KG_PER_HECTARE;
        $yieldUnit = $crop->yield_unit ?: self::DEFAULT_YIELD_UNIT;
        $expectedYieldKg = $yieldPerHa * $hectares;
        $harvestYieldFormatted = number_format((int) round($expectedYieldKg), 0, ',', '.').' '.$yieldUnit;

        $pricePerKg = $crop->estimated_price_per_kg !== null ? (float) $crop->estimated_price_per_kg : null;
        $estimatedRevenue = ($pricePerKg !== null && $pricePerKg > 0)
            ? round($expectedYieldKg * $pricePerKg, 0)
            : null;

        return [
            'crop' => $crop,
            'area' => $areaM2,
            'seeds' => $seedFormatted,
            'urea_kg' => $fertilizerUrea,
            'npk_kg' => $fertilizerNpk,
            'organik_kg' => $fertilizerOrganik,
            'harvest_yield' => $harvestYieldFormatted,
            'harvest_yield_kg' => round($expectedYieldKg, 1),
            'harvest_days' => (int) $crop->estimated_harvest_days,
            'price_per_kg' => $pricePerKg,
            'estimated_revenue' => $estimatedRevenue,
        ];
    }
}
