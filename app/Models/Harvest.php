<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Harvest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'land_id',
        'crop_id',
        'harvest_date',
        'actual_yield_kg',
        'yield_unit',
        'selling_price_per_kg',
        'total_revenue',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harvest_date' => 'date',
            'actual_yield_kg' => 'decimal:2',
            'selling_price_per_kg' => 'decimal:2',
            'total_revenue' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Land, $this>
     */
    public function land(): BelongsTo
    {
        return $this->belongsTo(Land::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Crop, $this>
     */
    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class);
    }
}
