<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Sổ kho bất biến. Không update, không delete — hủy bằng bút toán đảo.
 */
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'moved_at' => 'datetime',
        'type' => MovementType::class,
        'quantity' => 'integer',
        'balance_after' => 'integer',
        'unit_cost' => 'decimal:4',
        'total_cost' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Không được sửa bút toán kho. Hãy tạo bút toán đảo.'));
        static::deleting(fn () => throw new \LogicException('Không được xóa bút toán kho.'));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(StockLot::class, 'stock_lot_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sourceUrl(): ?string
    {
        return match ($this->source_type) {
            PurchaseOrder::class => route('purchases.show', $this->source_id),
            Sale::class => route('sales.show', $this->source_id),
            SalesReturn::class => route('returns.show', $this->source_id),
            StockAdjustment::class => route('adjustments.show', $this->source_id),
            default => null,
        };
    }
}
