<?php

namespace App\Models;

use App\Enums\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id', 'product_id', 'stock_lot_id', 'product_sku', 'product_name',
        'lot_code', 'shade_code', 'caliber_code', 'pieces_per_box', 'm2_per_box',
        'unit', 'quantity_input', 'quantity', 'billed_quantity', 'unit_price',
        'discount_amount', 'line_total', 'allocated_discount', 'net_amount',
        'unit_cost', 'cost_amount', 'delivered_quantity', 'returned_quantity', 'note',
    ];

    protected $casts = [
        'unit' => Unit::class,
        'quantity_input' => 'decimal:4',
        'quantity' => 'integer',
        'billed_quantity' => 'decimal:4',
        'unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
        'unit_cost' => 'decimal:4',
        'cost_amount' => 'decimal:2',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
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
