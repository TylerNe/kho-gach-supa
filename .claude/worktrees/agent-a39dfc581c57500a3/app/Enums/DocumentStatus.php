<?php

namespace App\Enums;

/** Trạng thái chung cho phiếu nhập, phiếu điều chỉnh. */
enum DocumentStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::Confirmed => 'Đã xác nhận',
            self::Cancelled => 'Đã hủy',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Confirmed => 'emerald',
            self::Cancelled => 'rose',
        };
    }
}
