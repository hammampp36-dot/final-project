<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Crop extends Model
{
    use HasFactory, SoftDeletes;

    public const MASTER_LIST_CACHE_KEY = 'crops.master_list';

    /**
     * Invalidate the cached crop master list whenever crops change.
     */
    protected static function booted(): void
    {
        static::saved(fn () => static::clearMasterListCache());
        static::deleted(fn () => static::clearMasterListCache());
        static::restored(fn () => static::clearMasterListCache());
    }

    /**
     * Retrieve the ordered crop master list from cache (10-minute TTL).
     *
     * @return Collection<int, Crop>
     */
    public static function cachedMasterList(): Collection
    {
        $cached = Cache::get(self::MASTER_LIST_CACHE_KEY);

        if (! is_array($cached)) {
            Cache::forget(self::MASTER_LIST_CACHE_KEY);
            $cached = Cache::remember(
                self::MASTER_LIST_CACHE_KEY,
                now()->addMinutes(10),
                fn (): array => static::query()->orderBy('name')->get()->map(fn (self $crop): array => $crop->getAttributes())->all()
            );
        }

        /** @var Collection<int, Crop> */
        return static::hydrate($cached);
    }

    /**
     * Clear the cached crop master list.
     */
    public static function clearMasterListCache(): void
    {
        Cache::forget(self::MASTER_LIST_CACHE_KEY);
    }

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

    /**
     * Get harvest yield records for this crop.
     *
     * @return HasMany<Harvest, $this>
     */
    public function harvests(): HasMany
    {
        return $this->hasMany(Harvest::class);
    }
}
