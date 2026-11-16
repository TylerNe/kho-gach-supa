<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'supplier_id', 'warehouse_id', 'status', 'ordered_at',
        'supplier_invoice_no', 'subtotal', 'discount_amount', 'shipping_fee',
        'other_fee', 'allocate_costs', 'total', 'paid_amount', 'payment_status',
        'due_date', 'note', 'created_by', 'confirmed_at', 'confirmed_by',
        'cancelled_at', 'cancelled_by', 'cancel_reason',
    ];

    protected $casts = [
        'status' => DocumentStatus::class,
        'ordered_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'other_fee' => 'decimal:2',
        'allocate_costs' => 'boolean',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_date' => 'date',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'source');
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
                ->orWhere('supplier_invoice_no', 'like', $like)
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $like));
        });
    }

    public function scopeConfirmed(Builder $q): Builder
    {
        return $q->where('status', DocumentStatus::Confirmed);
    }

    public function balance(): string
    {
        return Money::sub((string) $this->total, (string) $this->paid_amount);
    }

    public function isFullyPaid(): bool
    {
        return Money::cmp($this->balance(), '0') <= 0;
    }

    public function canConfirm(): bool
    {
        return $this->status === DocumentStatus::Draft && $this->items()->exists();
    }

    public function canCancel(): bool
    {
        return $this->status !== DocumentStatus::Cancelled;
    }

    public function updatePaymentStatus(): void
    {
        if ($this->status !== DocumentStatus::Confirmed) {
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

    /** Tính toán lại subtotal, total từ items. */
    public function recalculate(): void
    {
        $this->subtotal = $this->items()->sum('line_total');
        $this->total = Money::add(
            (string) $this->subtotal,
            Money::neg((string) $this->discount_amount),
            (string) $this->shipping_fee,
            (string) $this->other_fee
        );
        $this->saveQuietly();
    }
}
