<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'phone', 'email', 'address', 'tax_code', 'contact_person',
        'payment_term_days', 'notes', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean', 'payment_term_days' => 'integer'];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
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

        return $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like)
            ->orWhere('phone', 'like', $like)->orWhere('tax_code', 'like', $like));
    }

    /** Công nợ phải trả = tổng còn nợ của phiếu nhập đã xác nhận. */
    public function payableBalance(): string
    {
        return (string) $this->purchaseOrders()->where('status', 'confirmed')
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as bal')->value('bal');
    }
}
