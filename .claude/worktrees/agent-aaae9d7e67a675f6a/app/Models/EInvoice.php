<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EInvoice extends Model
{
    use HasFactory;

    protected $table = 'e_invoices';

    protected $fillable = [
        'sale_id', 'provider', 'status', 'idempotency_key', 'provider_request_id',
        'invoice_series', 'invoice_number', 'invoice_date', 'lookup_code',
        'pdf_url', 'xml_url', 'payload_hash', 'response_meta', 'last_error',
        'attempts', 'last_attempt_at', 'issued_at', 'created_by',
    ];

    protected $casts = [
        'invoice_date' => 'datetime',
        'response_meta' => 'array',
        'attempts' => 'integer',
        'last_attempt_at' => 'datetime',
        'issued_at' => 'datetime',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';

        return $q->where(function ($w) use ($like) {
            $w->where('invoice_number', 'like', $like)
                ->orWhere('lookup_code', 'like', $like)
                ->orWhereHas('sale', fn ($s) => $s->where('code', 'like', $like));
        });
    }

    public function scopeOfStatus(Builder $q, string $status): Builder
    {
        return $q->where('status', $status);
    }

    public function isIssued(): bool
    {
        return $this->status === 'issued';
    }

    public function canRetry(): bool
    {
        return in_array($this->status, ['pending', 'failed'], true) && $this->attempts < 5;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Chờ phát hành',
            'submitting' => 'Đang gửi',
            'issued' => 'Đã phát hành',
            'failed' => 'Lỗi',
            'cancelled' => 'Đã hủy',
            default => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'pending' => 'slate',
            'submitting' => 'amber',
            'issued' => 'emerald',
            'failed' => 'rose',
            'cancelled' => 'gray',
            default => 'slate',
        };
    }
}
