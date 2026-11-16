<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'expense_category_id', 'payment_method_id', 'amount',
        'spent_at', 'payee', 'reference', 'note', 'status',
        'voided_at', 'voided_by', 'void_reason', 'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'spent_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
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
                ->orWhere('payee', 'like', $like)
                ->orWhere('reference', 'like', $like)
                ->orWhereHas('expenseCategory', fn ($c) => $c->where('name', 'like', $like));
        });
    }

    public function scopeValid(Builder $q): Builder
    {
        return $q->where('status', 'valid');
    }

    public function isValid(): bool
    {
        return $this->status === 'valid';
    }

    public function canVoid(): bool
    {
        return $this->status === 'valid';
    }
}
