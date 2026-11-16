<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class StockAdjustment extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'type', 'warehouse_id', 'status', 'adjusted_at',
        'reason', 'note', 'created_by', 'confirmed_at', 'confirmed_by',
        'cancelled_at', 'cancelled_by', 'cancel_reason',
    ];

    protected $casts = [
        'status' => DocumentStatus::class,
        'adjusted_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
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

        return $q->where('code', 'like', $like)->orWhere('reason', 'like', $like);
    }

    public function scopeOfType(Builder $q, string $type): Builder
    {
        return $q->where('type', $type);
    }

    public function scopeConfirmed(Builder $q): Builder
    {
        return $q->where('status', DocumentStatus::Confirmed);
    }

    public function canConfirm(): bool
    {
        return $this->status === DocumentStatus::Draft && $this->items()->exists();
    }

    public function canCancel(): bool
    {
        return $this->status !== DocumentStatus::Cancelled;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'count' => 'Kiểm kê',
            'issue' => 'Xuất khác',
            'receive' => 'Nhập kho',
            default => $this->type,
        };
    }
}
