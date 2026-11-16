<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesQuote extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'customer_id', 'warehouse_id', 'status', 'quoted_at',
        'valid_until', 'subtotal', 'discount_amount', 'tax_rate', 'tax_amount',
        'total', 'note', 'created_by', 'confirmed_at', 'confirmed_by',
        'cancelled_at', 'cancelled_by', 'cancel_reason',
    ];

    protected $casts = [
        'status' => DocumentStatus::class,
        'quoted_at' => 'datetime',
        'valid_until' => 'date',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesQuoteItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';

        return $q->where(function ($w) use ($like) {
            $w->where('code', 'like', $like)
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like));
        });
    }

    public function scopeValid(Builder $q): Builder
    {
        return $q->where('status', DocumentStatus::Confirmed)
            ->where(fn ($w) => $w->whereNull('valid_until')->orWhere('valid_until', '>=', now()));
    }

    public function isExpired(): bool
    {
        return $this->valid_until && $this->valid_until < now();
    }

    public function canConfirm(): bool
    {
        return $this->status === DocumentStatus::Draft && $this->items()->exists();
    }

    public function canCancel(): bool
    {
        return $this->status !== DocumentStatus::Cancelled;
    }

    /** Tính toán lại subtotal, tax, total từ items. */
    public function recalculate(): void
    {
        $this->subtotal = $this->items()->sum('line_total');
        $netAmount = Money::sub((string) $this->subtotal, (string) $this->discount_amount);
        $this->tax_amount = Money::round(Money::mul($netAmount, Money::div((string) $this->tax_rate, '100', 6), 6));
        $this->total = Money::add($netAmount, (string) $this->tax_amount);
        $this->saveQuietly();
    }
}
