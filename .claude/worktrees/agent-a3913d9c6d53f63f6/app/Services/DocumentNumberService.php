<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

/**
 * Sinh mã chứng từ tự động theo format: PREFIX-yymm-xxxx
 * Ví dụ: HD-2610-0001, PN-2610-0123, PK-2610-0045
 */
class DocumentNumberService
{
    /**
     * Sinh mã chứng từ mới.
     *
     * @param  string  $prefix  Tiền tố (HD, PN, PK, PT, PC, BG, TH, CC)
     * @param  \DateTimeInterface|null  $date  Ngày chứng từ, mặc định hôm nay
     * @return string Mã chứng từ đầy đủ
     */
    public function generate(string $prefix, ?\DateTimeInterface $date = null): string
    {
        $date = $date ?? now();
        $period = $date->format('ym'); // yymm: 2610

        return DB::transaction(function () use ($prefix, $period) {
            // Lock để tránh race condition
            $sequence = DocumentSequence::where('prefix', $prefix)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = DocumentSequence::create([
                    'prefix' => $prefix,
                    'period' => $period,
                    'last_number' => 0,
                ]);
            }

            $sequence->last_number += 1;
            $sequence->save();

            $number = str_pad((string) $sequence->last_number, 4, '0', STR_PAD_LEFT);

            return "{$prefix}-{$period}-{$number}";
        });
    }

    /**
     * Sinh mã theo loại chứng từ.
     */
    public function forPurchase(?\DateTimeInterface $date = null): string
    {
        return $this->generate('PN', $date);
    }

    public function forSale(?\DateTimeInterface $date = null): string
    {
        return $this->generate('HD', $date);
    }

    public function forStockAdjustment(?\DateTimeInterface $date = null): string
    {
        return $this->generate('PK', $date);
    }

    public function forQuote(?\DateTimeInterface $date = null): string
    {
        return $this->generate('BG', $date);
    }

    public function forReturn(?\DateTimeInterface $date = null): string
    {
        return $this->generate('TH', $date);
    }

    public function forPayment(string $direction, ?\DateTimeInterface $date = null): string
    {
        $prefix = $direction === 'in' ? 'PT' : 'PC';

        return $this->generate($prefix, $date);
    }

    public function forExpense(?\DateTimeInterface $date = null): string
    {
        return $this->generate('CC', $date);
    }

    /**
     * Lấy số tiếp theo mà không lưu (để preview).
     */
    public function preview(string $prefix, ?\DateTimeInterface $date = null): string
    {
        $date = $date ?? now();
        $period = $date->format('ym');

        $sequence = DocumentSequence::where('prefix', $prefix)
            ->where('period', $period)
            ->first();

        $nextNumber = ($sequence?->last_number ?? 0) + 1;
        $number = str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        return "{$prefix}-{$period}-{$number}";
    }
}
