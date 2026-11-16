<?php

namespace App\Models;

use App\Enums\CustomerType;
use App\Enums\SaleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'type', 'phone', 'email', 'address', 'tax_code',
        'payment_term_days', 'credit_limit', 'notes', 'is_active',
    ];

    protected $casts = [
        'type' => CustomerType::class,
        'is_active' => 'boolean',
        'payment_term_days' => 'integer',
        'credit_limit' => 'decimal:2',
    ];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        $like = '%'.$term.'%';
        $digits = preg_replace('/\D/', '', $term);

        return $q->where(function ($w) use ($like, $digits) {
            $w->where('name', 'like', $like)->orWhere('code', 'like', $like)->orWhere('tax_code', 'like', $like);
            if ($digits !== '') {
                $w->orWhere('phone', 'like', '%'.$digits.'%');
            }
        });
    }

    /** Công nợ phải thu = tổng balance của đơn đã xác nhận (chưa hủy). */
    public function receivableBalance(): string
    {
        return (string) $this->sales()->whereIn('status', SaleStatus::effective())
            ->selectRaw('COALESCE(SUM(balance), 0) as bal')->value('bal');
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '84') && strlen($digits) >= 11) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits === '' ? null : $digits;
    }
}
