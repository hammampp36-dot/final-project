<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    /**
     * Get the canonical transaction categories from config.
     *
     * @return array<string, list<string>>
     */
    public static function categories(): array
    {
        /** @var array<string, list<string>> $categories */
        $categories = config('agrismart.transaction_categories', self::CATEGORIES);

        return $categories;
    }

    /**
     * Fallback standardized categories (mirrored in config/agrismart.php).
     *
     * @var array<string, list<string>>
     */
    public const CATEGORIES = [
        'income' => [
            'Penjualan Hasil Panen',
            'Subsidi / Bantuan Pertanian',
            'Sewa Alsintan / Alat Tani',
            'Penjualan Bibit / Benih',
            'Lain-lain (Pemasukan)',
        ],
        'expense' => [
            'Pembelian Pupuk & Obat',
            'Pembelian Bibit / Benih Unggul',
            'Upah Tenaga Kerja Tani',
            'Bahan Bakar Mesin & Irigasi',
            'Sewa Lahan / Alsintan',
            'Operasional & Transportasi',
            'Lain-lain (Pengeluaran)',
        ],
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'type',
        'category',
        'amount',
        'transaction_date',
        'description',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
        ];
    }

    /**
     * Get the user that owns the transaction.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
