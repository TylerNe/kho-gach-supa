<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SalesReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'sale_id', 'customer_id', 'warehouse_id', 'returned_at',
        'net_amount', 'tax_amount', 'total', 'cost_amount', 'reason', 'note', 'created_by',
    ];

    protected $casts = [
        'returned_at' => 'datetime',
        'net_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'cost_amount' => 'decimal:2',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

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
        return $this->hasMany(SalesReturnItem::class);
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'source');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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
                ->orWhereHas('sale', fn ($s) => $s->where('code', 'like', $like))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like));
        });
    }

    /** Tính toán lại từ items. */
    public function recalculate(): void
    {
        $this->net_amount = $this->items()->sum('net_amount');
        $this->tax_amount = $this->items()->sum('tax_amount');
        $this->total = Money::add((string) $this->net_amount, (string) $this->tax_amount);
        $this->cost_amount = $this->items()->sum('cost_amount');
        $this->saveQuietly();
    }
}
