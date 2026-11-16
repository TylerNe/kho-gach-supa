<?php

namespace App\Models;

use App\Enums\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesQuoteItem extends Model
{
    protected $fillable = [
        'sales_quote_id', 'product_id', 'unit', 'quantity_input',
        'quantity', 'billed_quantity', 'unit_price', 'discount_amount',
        'line_total', 'note',
    ];

    protected $casts = [
        'unit' => Unit::class,
        'quantity_input' => 'decimal:4',
        'quantity' => 'integer',
        'billed_quantity' => 'decimal:4',
        'unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function salesQuote(): BelongsTo
    {
        return $this->belongsTo(SalesQuote::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
