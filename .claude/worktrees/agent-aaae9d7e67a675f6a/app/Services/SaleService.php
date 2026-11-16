<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(
        protected InventoryService $inventory
    ) {}

    public function confirmSale(Sale $sale, int $userId): Sale
    {
        if (! $sale->canConfirm()) {
            throw new \RuntimeException('Không thể xác nhận đơn hàng này.');
        }

        return DB::transaction(function () use ($sale, $userId) {
            foreach ($sale->items as $item) {
                if (! $item->stock_lot_id) {
                    throw new \RuntimeException("Dòng #{$item->id} chưa chọn lô hàng.");
                }

                $this->inventory->issue(
                    lot: $item->stockLot,
                    quantity: $item->quantity,
                    type: MovementType::SaleOut,
                    source: $sale,
                    sourceLineId: $item->id,
                    createdBy: $userId,
                    movedAt: $sale->sold_at,
                    note: "Xuất bán đơn {$sale->code}"
                );
            }

            $sale->status = SaleStatus::Confirmed;
            $sale->confirmed_at = now();
            $sale->confirmed_by = $userId;
            $sale->save();

            $sale->updatePaymentStatus();

            return $sale->fresh();
        });
    }

    public function cancelSale(Sale $sale, int $userId, string $reason): Sale
    {
        if (! $sale->canCancel()) {
            throw new \RuntimeException('Không thể hủy đơn hàng này.');
        }

        return DB::transaction(function () use ($sale, $userId, $reason) {
            if ($sale->status->isEffective()) {
                $movements = $sale->movements()->whereNull('reversal_of_id')->get();
                foreach ($movements as $movement) {
                    $this->inventory->reverse(
                        originalMovement: $movement,
                        cancelSource: $sale,
                        createdBy: $userId,
                        note: "Hủy đơn {$sale->code}: {$reason}"
                    );
                }
            }

            $sale->status = SaleStatus::Cancelled;
            $sale->cancelled_at = now();
            $sale->cancelled_by = $userId;
            $sale->cancel_reason = $reason;
            $sale->save();

            $sale->updatePaymentStatus();

            return $sale->fresh();
        });
    }

    public function calculateItemCost(SaleItem $item): void
    {
        $product = $item->product;
        $unitCost = (string) $product->average_cost;
        $item->unit_cost = Money::round($unitCost, 4);
        $item->cost_amount = Money::round(Money::mul($unitCost, (string) $item->quantity, 6), 2);
        $item->save();
    }
}
