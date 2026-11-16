<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Sale;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    public function recordPayment(
        string $direction,
        string $code,
        string $amount,
        string $method,
        ?\DateTimeInterface $paidAt,
        ?int $partyId,
        ?string $partyType,
        ?int $saleId,
        ?string $reference,
        ?string $note,
        int $createdBy
    ): Payment {
        if (! in_array($direction, ['in', 'out'], true)) {
            throw new \InvalidArgumentException('Direction phải là "in" hoặc "out".');
        }

        if (Money::compare($amount, '0') <= 0) {
            throw new \InvalidArgumentException('Số tiền phải lớn hơn 0.');
        }

        return DB::transaction(function () use (
            $direction, $code, $amount, $method, $paidAt, $partyId, $partyType,
            $saleId, $reference, $note, $createdBy
        ) {
            $payment = Payment::create([
                'code' => $code,
                'direction' => $direction,
                'amount' => Money::round($amount, 2),
                'method' => $method,
                'paid_at' => $paidAt ?? now(),
                'party_id' => $partyId,
                'party_type' => $partyType,
                'sale_id' => $saleId,
                'reference' => $reference,
                'note' => $note,
                'created_by' => $createdBy,
            ]);

            if ($saleId) {
                $sale = Sale::find($saleId);
                $sale?->updatePaymentStatus();
            }

            return $payment;
        });
    }

    public function deletePayment(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $saleId = $payment->sale_id;
            $payment->delete();

            if ($saleId) {
                $sale = Sale::find($saleId);
                $sale?->updatePaymentStatus();
            }
        });
    }

    public function getCustomerDebt(int $customerId): string
    {
        $totalSales = Sale::where('customer_id', $customerId)
            ->whereIn('status', ['confirmed', 'delivering', 'completed'])
            ->sum('grand_total');

        $totalPaid = Payment::where('direction', 'in')
            ->where('party_type', 'customer')
            ->where('party_id', $customerId)
            ->sum('amount');

        return Money::sub((string) $totalSales, (string) $totalPaid);
    }

    public function getSupplierDebt(int $supplierId): string
    {
        $totalPurchases = \App\Models\PurchaseOrder::where('supplier_id', $supplierId)
            ->whereIn('status', ['confirmed', 'completed'])
            ->sum('grand_total');

        $totalPaid = Payment::where('direction', 'out')
            ->where('party_type', 'supplier')
            ->where('party_id', $supplierId)
            ->sum('amount');

        return Money::sub((string) $totalPurchases, (string) $totalPaid);
    }
}
