<?php

namespace App\Enums;

enum MovementType: string
{
    case PurchaseIn = 'purchase_in';
    case PurchaseCancel = 'purchase_cancel';
    case SaleOut = 'sale_out';
    case SaleCancel = 'sale_cancel';
    case ReturnIn = 'return_in';
    case AdjustmentIn = 'adjustment_in';
    case AdjustmentOut = 'adjustment_out';
    case IssueOut = 'issue_out';
    case AdjustmentCancel = 'adjustment_cancel';

    public function label(): string
    {
        return match ($this) {
            self::PurchaseIn => 'Nhập mua',
            self::PurchaseCancel => 'Hủy phiếu nhập',
            self::SaleOut => 'Xuất bán',
            self::SaleCancel => 'Hủy đơn bán',
            self::ReturnIn => 'Khách trả hàng',
            self::AdjustmentIn => 'Kiểm kê tăng',
            self::AdjustmentOut => 'Kiểm kê giảm',
            self::IssueOut => 'Xuất khác',
            self::AdjustmentCancel => 'Hủy điều chỉnh',
        };
    }
}
