<?php

namespace App\Models;

use App\Enums\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id', 'product_id', 'stock_lot_id',
        'lot_code', 'shade_code', 'caliber_code', 'unit',
        'quantity_input', 'quantity', 'billed_quantity',
        'unit_price', 'discount_amount', 'line_total',
        'allocated_cost', 'unit_cost', 'note',
    ];

    protected $casts = [
        'unit' => Unit::class,
        'quantity_input' => 'decimal:4',
        'quantity' => 'integer',
        'billed_quantity' => 'decimal:4',
        'unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
        'allocated_cost' => 'decimal:2',
        'unit_cost' => 'decimal:4',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function stockLot(): BelongsTo
    {
        return $this->belongsTo(StockLot::class);
    }
}
