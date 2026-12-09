<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Optional transient reason recorded on audit log entries for updates/deletions.
     */
    public ?string $auditReason = null;

    /**
     * Automatically log financial transaction modifications and deletions to audit_logs.
     */
    protected static function booted(): void
    {
        static::updated(function (self $transaction): void {
            $changes = $transaction->getChanges();
            unset($changes['updated_at'], $changes['deleted_at']);

            if ($changes === []) {
                return;
            }

            $oldValues = array_intersect_key($transaction->getOriginal(), $changes);

            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'updated',
                'auditable_type' => self::class,
                'auditable_id' => $transaction->id,
                'reason' => $transaction->auditReason ?? (is_string(request()?->input('reason')) ? request()->input('reason') : null),
                'old_values' => $oldValues,
                'new_values' => $changes,
            ]);
        });

        static::deleted(function (self $transaction): void {
            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'deleted',
                'auditable_type' => self::class,
                'auditable_id' => $transaction->id,
                'reason' => $transaction->auditReason ?? (is_string(request()?->input('reason')) ? request()->input('reason') : null),
                'old_values' => $transaction->only(['user_id', 'type', 'category', 'amount', 'transaction_date', 'description']),
                'new_values' => null,
            ]);
        });
    }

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
        return $this->belongsTo(User::class)->withTrashed();
    }
}
