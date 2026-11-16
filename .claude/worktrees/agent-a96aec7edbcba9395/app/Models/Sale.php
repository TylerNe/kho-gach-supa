<?php

namespace App\Models;

use App\Enums\SaleStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'customer_id', 'warehouse_id', 'sales_quote_id', 'status',
        'sold_at', 'customer_name', 'customer_phone', 'customer_address',
        'customer_tax_code', 'delivery_address', 'construction_site',
        'scheduled_delivery_at', 'delivery_note', 'subtotal', 'discount_amount', 'tax_rate',
        'tax_amount', 'total', 'cogs_amount', 'paid_amount', 'balance',
        'payment_status', 'delivery_status', 'due_date', 'note', 'created_by',
        'confirmed_at', 'confirmed_by', 'cancelled_at', 'cancelled_by', 'cancel_reason',
    ];

    protected $casts = [
        'status' => SaleStatus::class,
        'sold_at' => 'datetime',
        'scheduled_delivery_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'cogs_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance' => 'decimal:2',
        'due_date' => 'date',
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

    public function salesQuote(): BelongsTo
    {
        return $this->belongsTo(SalesQuote::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'source');
    }

    public function eInvoice(): HasOne
    {
        return $this->hasOne(EInvoice::class);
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
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('customer_phone', 'like', $like)
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like));
        });
    }

    public function scopeEffective(Builder $q): Builder
    {
        return $q->whereIn('status', SaleStatus::effective());
    }

    public function isFullyPaid(): bool
    {
        return Money::cmp((string) $this->balance, '0') <= 0;
    }

    public function canConfirm(): bool
    {
        return $this->status === SaleStatus::Draft && $this->items()->exists();
    }

    public function canCancel(): bool
    {
        return $this->status !== SaleStatus::Cancelled;
    }

    public function canIssueEInvoice(): bool
    {
        return $this->status->isEffective()
            && ! $this->eInvoice()->exists()
            && config('services.einvoice.provider') !== 'none';
    }

    public function grossProfit(): string
    {
        $netRevenue = Money::sub((string) $this->subtotal, (string) $this->discount_amount);

        return Money::sub($netRevenue, (string) $this->cost_amount);
    }

    public function profitMargin(): string
    {
        $netRevenue = Money::sub((string) $this->subtotal, (string) $this->discount_amount);
        if (Money::isZero($netRevenue)) {
            return '0';
        }

        return Money::mul(Money::div($this->grossProfit(), $netRevenue, 6), '100', 2);
    }

    /** Tính toán lại subtotal, tax, total, cost từ items. */
    public function recalculate(): void
    {
        $this->subtotal = $this->items()->sum('line_total');
        $this->cost_amount = $this->items()->sum('cost_amount');
        $netAmount = Money::sub((string) $this->subtotal, (string) $this->discount_amount);
        $this->tax_amount = Money::round(Money::mul($netAmount, Money::div((string) $this->tax_rate, '100', 6), 6));
        $this->total = Money::add($netAmount, (string) $this->tax_amount);
        $this->balance = Money::sub((string) $this->total, (string) $this->paid_amount);
        $this->saveQuietly();
    }

    public function updatePaymentStatus(): void
    {
        if (! $this->status->isEffective()) {
            $this->payment_status = 'unpaid';
        } elseif ($this->isFullyPaid()) {
            $this->payment_status = 'paid';
        } elseif (Money::cmp((string) $this->paid_amount, '0') > 0) {
            $this->payment_status = 'partial';
        } else {
            $this->payment_status = 'unpaid';
        }

        $this->saveQuietly();
    }
}
