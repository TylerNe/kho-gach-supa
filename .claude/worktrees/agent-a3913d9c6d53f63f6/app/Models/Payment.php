<?php

namespace App\Models;

use App\Enums\PaymentKind;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'direction', 'kind', 'customer_id', 'supplier_id',
        'payable_type', 'payable_id', 'payment_method_id', 'amount',
        'paid_at', 'reference', 'note', 'status', 'voided_at',
        'voided_by', 'void_reason', 'created_by',
    ];

    protected $casts = [
        'kind' => PaymentKind::class,
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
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
                ->orWhere('reference', 'like', $like)
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like))
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $like));
        });
    }

    public function scopeValid(Builder $q): Builder
    {
        return $q->where('status', 'valid');
    }

    public function scopeOfDirection(Builder $q, string $direction): Builder
    {
        return $q->where('direction', $direction);
    }

    public function isValid(): bool
    {
        return $this->status === 'valid';
    }

    public function canVoid(): bool
    {
        return $this->status === 'valid';
    }

    public function signedAmount(): string
    {
        return $this->direction === 'in'
            ? (string) $this->amount
            : Money::neg((string) $this->amount);
    }
}
