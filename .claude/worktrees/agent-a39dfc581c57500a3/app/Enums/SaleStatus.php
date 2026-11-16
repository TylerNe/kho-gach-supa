<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case PartiallyDelivered = 'partially_delivered';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::Confirmed => 'Đã xác nhận',
            self::PartiallyDelivered => 'Đã giao một phần',
            self::Completed => 'Hoàn tất',
            self::Cancelled => 'Đã hủy',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Confirmed => 'sky',
            self::PartiallyDelivered => 'amber',
            self::Completed => 'emerald',
            self::Cancelled => 'rose',
        };
    }

    /** Các trạng thái đã ghi nhận doanh thu/xuất kho. */
    public static function effective(): array
    {
        return [self::Confirmed->value, self::PartiallyDelivered->value, self::Completed->value];
    }

    public function isEffective(): bool
    {
        return in_array($this->value, self::effective(), true);
    }
}
