<?php

namespace App\Enums;

enum PaymentKind: string
{
    case SalePayment = 'sale_payment';        // khách trả tiền (thu)
    case SaleRefund = 'sale_refund';          // hoàn tiền khách (chi)
    case PurchasePayment = 'purchase_payment'; // trả NCC (chi)
    case PurchaseRefund = 'purchase_refund';  // NCC hoàn tiền (thu)

    public function label(): string
    {
        return match ($this) {
            self::SalePayment => 'Thu tiền khách',
            self::SaleRefund => 'Hoàn tiền khách',
            self::PurchasePayment => 'Trả nhà cung cấp',
            self::PurchaseRefund => 'NCC hoàn tiền',
        };
    }

    public function direction(): string
    {
        return match ($this) {
            self::SalePayment, self::PurchaseRefund => 'in',
            self::SaleRefund, self::PurchasePayment => 'out',
        };
    }

    public function prefix(): string
    {
        return $this->direction() === 'in' ? 'PT' : 'PC';
    }
}
