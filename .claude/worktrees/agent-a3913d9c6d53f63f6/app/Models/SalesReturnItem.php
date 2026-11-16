<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReturnItem extends Model
{
    protected $fillable = [
        'sales_return_id', 'sale_item_id', 'product_id', 'stock_lot_id',
        'quantity', 'restock_quantity', 'condition', 'net_amount',
        'tax_amount', 'unit_cost', 'cost_amount',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'restock_quantity' => 'integer',
        'net_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'unit_cost' => 'decimal:4',
        'cost_amount' => 'decimal:2',
    ];

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class);
    }

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function stockLot(): BelongsTo
    {
        return $this->belongsTo(StockLot::class);
    }

    public function conditionLabel(): string
    {
        return match ($this->condition) {
            'good' => 'Nguyên vẹn',
            'damaged' => 'Hư hỏng',
            default => $this->condition,
        };
    }
}
