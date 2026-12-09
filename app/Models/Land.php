<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Land extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'area_size',
        'location',
        'qr_code_text',
    ];

    /**
     * Build the canonical deep-link URL embedded in a land's QR code.
     */
    public static function qrDeepLink(self $land): string
    {
        return route('lands.show', $land);
    }

    /**
     * Parse legacy text area_size values (e.g. "1.500 m²", "0.5 Hektar") into numeric m².
     * Returns null when the value cannot be parsed safely.
     */
    public static function parseAreaSizeToM2(mixed $raw): ?float
    {
        if ($raw === null) {
            return null;
        }

        if (is_int($raw) || is_float($raw)) {
            $value = (float) $raw;

            return ($value > 0 && $value <= 9999999999.99) ? round($value, 2) : null;
        }

        $text = trim((string) $raw);
        if ($text === '') {
            return null;
        }

        if (is_numeric($text)) {
            $value = (float) $text;

            return ($value > 0 && $value <= 9999999999.99) ? round($value, 2) : null;
        }

        $isHectare = (bool) preg_match('/\b(hektar|ha)\b/i', $text);

        if (! preg_match('/[\d.,]+/', $text, $matches)) {
            return null;
        }

        $numberStr = $matches[0];
        $hasDot = str_contains($numberStr, '.');
        $hasComma = str_contains($numberStr, ',');

        if ($hasDot && $hasComma) {
            if (strrpos($numberStr, ',') > strrpos($numberStr, '.')) {
                $normalized = str_replace(',', '.', str_replace('.', '', $numberStr));
            } else {
                $normalized = str_replace(',', '', $numberStr);
            }
        } elseif ($hasDot) {
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $numberStr)) {
                $normalized = str_replace('.', '', $numberStr);
            } else {
                $normalized = $numberStr;
            }
        } elseif ($hasComma) {
            if (preg_match('/^\d{1,3}(,\d{3})+$/', $numberStr)) {
                $normalized = str_replace(',', '', $numberStr);
            } else {
                $normalized = str_replace(',', '.', $numberStr);
            }
        } else {
            $normalized = $numberStr;
        }

        if (! is_numeric($normalized)) {
            return null;
        }

        $value = (float) $normalized;
        if ($isHectare) {
            $value *= 10000;
        }

        if ($value <= 0 || $value > 9999999999.99) {
            return null;
        }

        return round($value, 2);
    }

    /**
     * Format area size safely for display (supports numeric values, null, and legacy strings).
     */
    public function getFormattedAreaSizeAttribute(): string
    {
        if ($this->area_size === null || $this->area_size === '') {
            return '0 m²';
        }

        if (is_numeric($this->area_size)) {
            $value = (float) $this->area_size;
            $decimals = floor($value) != $value ? 2 : 0;

            return number_format($value, $decimals, ',', '.').' m²';
        }

        return (string) $this->area_size;
    }

    /**
     * Get the user that owns the land.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Get schedules for this land.
     *
     * @return HasMany<Schedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * Get harvest yield records for this land.
     *
     * @return HasMany<Harvest, $this>
     */
    public function harvests(): HasMany
    {
        return $this->hasMany(Harvest::class);
    }
}
