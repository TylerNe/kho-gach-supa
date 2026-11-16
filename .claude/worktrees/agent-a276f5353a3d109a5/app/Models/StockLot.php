<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lô hàng: (sản phẩm, kho, mã lô, sắc độ, calibre). quantity là cache của tổng ledger,
 * chỉ InventoryService được thay đổi (luôn kèm stock_movement).
 */
class StockLot extends Model
{
    protected $fillable = ['product_id', 'warehouse_id', 'lot_code', 'shade_code', 'caliber_code'];

    protected $casts = [
        'quantity' => 'integer',
        'first_received_at' => 'datetime',
        'last_movement_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function label(): string
    {
        return "Lô {$this->lot_code} · Sắc {$this->shade_code} · Cal {$this->caliber_code}";
    }
}
