<?php

namespace App\Models;

use App\Enums\Unit;
use App\Support\Money;
use App\Support\Units;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    /** average_cost chỉ do InventoryService cập nhật — không cho gán hàng loạt. */
    protected $fillable = [
        'sku', 'name', 'category_id', 'brand', 'size', 'width_cm', 'length_cm', 'material',
        'surface', 'color', 'image_path', 'pieces_per_box', 'm2_per_box', 'price_unit',
        'reference_cost', 'retail_price', 'wholesale_price', 'min_stock', 'is_active', 'notes',
    ];

    protected $casts = [
        'pieces_per_box' => 'integer',
        'm2_per_box' => 'decimal:4',
        'price_unit' => Unit::class,
        'reference_cost' => 'decimal:2',
        'retail_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'average_cost' => 'decimal:4',
        'min_stock' => 'integer',
        'is_active' => 'boolean',
    ];

    public const SURFACES = ['Bóng', 'Bóng kính', 'Mờ', 'Nhám', 'Sần', 'Satin'];

    public const MATERIALS = ['Porcelain (gạch xương đồng chất)', 'Ceramic', 'Granite', 'Bán sứ', 'Gạch thẻ', 'Gạch nung'];

    public const SIZES = ['30x30', '30x60', '40x40', '40x80', '50x50', '60x60', '60x120', '80x80', '75x150', '100x100', '120x120'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id')->withTrashed();
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): ?ProductImage
    {
        if ($this->relationLoaded('images')) {
            return $this->images->where('is_primary', true)->first();
        }
        return $this->images()->where('is_primary', true)->first();
    }

    public function lots(): HasMany
    {
        return $this->hasMany(StockLot::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }

        return $q->where(function (Builder $w) use ($term) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $w->where('sku', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('brand', 'like', $like)
                ->orWhere('size', 'like', $like)
                ->orWhere('color', 'like', $like)
                ->orWhereHas('lots', fn ($l) => $l->where('lot_code', 'like', $like)->orWhere('shade_code', 'like', $like));
        });
    }

    /** Tổng tồn (viên) — dùng withSum('lots', 'quantity') khi liệt kê để tránh N+1. */
    public function stockPieces(): int
    {
        if (array_key_exists('lots_sum_quantity', $this->attributes)) {
            return (int) $this->attributes['lots_sum_quantity'];
        }

        return (int) $this->lots()->sum('quantity');
    }

    public function stockM2(?int $pieces = null): string
    {
        return Units::m2($pieces ?? $this->stockPieces(), $this->pieces_per_box, (string) $this->m2_per_box);
    }

    public function describeQty(int $pieces): string
    {
        return Units::describe($pieces, $this->pieces_per_box);
    }

    public function isLowStock(?int $pieces = null): bool
    {
        return $this->min_stock > 0 && ($pieces ?? $this->stockPieces()) <= $this->min_stock;
    }

    public function hasTransactions(): bool
    {
        return $this->movements()->exists()
            || PurchaseOrderItem::where('product_id', $this->id)->exists()
            || SaleItem::where('product_id', $this->id)->exists()
            || SalesQuoteItem::where('product_id', $this->id)->exists();
    }

    /** Giá theo bậc (retail|wholesale) quy đổi sang đơn vị bán. */
    public function priceFor(string $tier, Unit $unit): string
    {
        $base = $tier === 'wholesale' && Money::cmp((string) $this->wholesale_price, '0') > 0
            ? (string) $this->wholesale_price
            : (string) $this->retail_price;

        return Units::convertPrice($base, $this->price_unit, $unit, $this->pieces_per_box, (string) $this->m2_per_box);
    }

    public function m2PerPiece(): string
    {
        return Money::round(Money::div((string) $this->m2_per_box, (string) $this->pieces_per_box, 8), 6);
    }

    public function imageUrl(): ?string
    {
        // Prioritize images from product_images table
        $primary = $this->primaryImage();
        if ($primary) {
            return $primary->url();
        }
        
        // Fallback to image_path if exists
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function thumbnailUrl(?int $width = 200, ?int $height = 200): ?string
    {
        $primary = $this->primaryImage();
        if ($primary) {
            return $primary->thumbnailUrl($width, $height);
        }
        
        return $this->imageUrl();
    }

    /** Dữ liệu gọn cho trình soạn chứng từ (JSON). */
    public function toEditorArray(?int $warehouseId = null): array
    {
        $lots = $this->relationLoaded('lots') ? $this->lots : $this->lots()->get();
        if ($warehouseId) {
            $lots = $lots->where('warehouse_id', $warehouseId);
        }

        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'size' => $this->size,
            'pieces_per_box' => $this->pieces_per_box,
            'm2_per_box' => (string) $this->m2_per_box,
            'price_unit' => $this->price_unit->value,
            'retail_price' => (string) $this->retail_price,
            'wholesale_price' => (string) $this->wholesale_price,
            'reference_cost' => (string) $this->reference_cost,
            'average_cost' => (string) $this->average_cost,
            'stock' => (int) $lots->sum('quantity'),
            'image_url' => $this->thumbnailUrl(120, 120),
            'lots' => $lots->filter(fn ($l) => $l->quantity > 0)->values()->map(fn (StockLot $l) => [
                'id' => $l->id,
                'lot_code' => $l->lot_code,
                'shade_code' => $l->shade_code,
                'caliber_code' => $l->caliber_code,
                'quantity' => (int) $l->quantity,
                'label' => $l->label(),
            ])->all(),
        ];
    }
}
