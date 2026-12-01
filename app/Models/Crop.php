<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Crop extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'category',
        'planting_guide',
        'estimated_harvest_days',
        'seeds_per_hectare',
        'seed_unit',
        'urea_kg_per_hectare',
        'npk_kg_per_hectare',
        'organic_kg_per_hectare',
        'expected_yield_kg_per_hectare',
        'yield_unit',
        'estimated_price_per_kg',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_harvest_days' => 'integer',
            'seeds_per_hectare' => 'float',
            'urea_kg_per_hectare' => 'float',
            'npk_kg_per_hectare' => 'float',
            'organic_kg_per_hectare' => 'float',
            'expected_yield_kg_per_hectare' => 'float',
            'estimated_price_per_kg' => 'float',
        ];
    }

    /**
     * Get schedules for this crop.
     *
     * @return HasMany<Schedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }
}
