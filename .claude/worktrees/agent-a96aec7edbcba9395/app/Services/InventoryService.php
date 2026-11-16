<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\StockLot;
use App\Models\StockMovement;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function receive(
        Product $product,
        int $warehouseId,
        string $lotCode,
        string $shadeCode,
        string $caliberCode,
        int $quantity,
        string $unitCost,
        MovementType $type,
        Model $source,
        ?int $sourceLineId,
        int $createdBy,
        ?\DateTimeInterface $movedAt = null,
        ?string $note = null
    ): StockMovement {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Số lượng nhập phải > 0.');
        }

        return DB::transaction(function () use (
            $product, $warehouseId, $lotCode, $shadeCode, $caliberCode,
            $quantity, $unitCost, $type, $source, $sourceLineId, $createdBy, $movedAt, $note
        ) {
            $lot = StockLot::where('product_id', $product->id)
                ->where('warehouse_id', $warehouseId)
                ->where('lot_code', $lotCode)
                ->where('shade_code', $shadeCode)
                ->where('caliber_code', $caliberCode)
                ->lockForUpdate()
                ->first();

            if (! $lot) {
                $lot = StockLot::create([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouseId,
                    'lot_code' => $lotCode,
                    'shade_code' => $shadeCode,
                    'caliber_code' => $caliberCode,
                    'quantity' => 0,
                    'first_received_at' => $movedAt ?? now(),
                ]);
            }

            $oldQty = $lot->quantity;
            $newQty = $oldQty + $quantity;

            $product = Product::where('id', $product->id)->lockForUpdate()->first();
            $this->updateMovingAverageCost($product, $quantity, $unitCost);

            $lot->quantity = $newQty;
            $lot->last_movement_at = $movedAt ?? now();
            $lot->save();

            return StockMovement::create([
                'moved_at' => $movedAt ?? now(),
                'product_id' => $product->id,
                'warehouse_id' => $warehouseId,
                'stock_lot_id' => $lot->id,
                'type' => $type,
                'quantity' => $quantity,
                'unit_cost' => Money::round($unitCost, 4),
                'total_cost' => Money::round(Money::mul($unitCost, (string) $quantity, 6), 2),
                'balance_after' => $newQty,
                'source_type' => get_class($source),
                'source_id' => $source->id,
                'source_line_id' => $sourceLineId,
                'note' => $note,
                'created_by' => $createdBy,
            ]);
        });
    }

    public function issue(
        StockLot $lot,
        int $quantity,
        MovementType $type,
        Model $source,
        ?int $sourceLineId,
        int $createdBy,
        ?\DateTimeInterface $movedAt = null,
        ?string $note = null
    ): StockMovement {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Số lượng xuất phải > 0.');
        }

        return DB::transaction(function () use (
            $lot, $quantity, $type, $source, $sourceLineId, $createdBy, $movedAt, $note
        ) {
            $lot = StockLot::where('id', $lot->id)->lockForUpdate()->first();
            $oldQty = $lot->quantity;
            $newQty = $oldQty - $quantity;

            if ($newQty < 0 && ! config('inventory.allow_negative', false)) {
                throw new \RuntimeException(
                    "Không đủ tồn để xuất. Tồn hiện tại: {$oldQty} viên, yêu cầu: {$quantity} viên."
                );
            }

            $product = Product::find($lot->product_id);
            $unitCost = (string) $product->average_cost;

            $lot->quantity = $newQty;
            $lot->last_movement_at = $movedAt ?? now();
            $lot->save();

            return StockMovement::create([
                'moved_at' => $movedAt ?? now(),
                'product_id' => $lot->product_id,
                'warehouse_id' => $lot->warehouse_id,
                'stock_lot_id' => $lot->id,
                'type' => $type,
                'quantity' => -$quantity,
                'unit_cost' => Money::round($unitCost, 4),
                'total_cost' => Money::round(Money::neg(Money::mul($unitCost, (string) $quantity, 6)), 2),
                'balance_after' => $newQty,
                'source_type' => get_class($source),
                'source_id' => $source->id,
                'source_line_id' => $sourceLineId,
                'note' => $note,
                'created_by' => $createdBy,
            ]);
        });
    }

    public function reverse(
        StockMovement $originalMovement,
        Model $cancelSource,
        int $createdBy,
        ?\DateTimeInterface $movedAt = null,
        ?string $note = null
    ): StockMovement {
        return DB::transaction(function () use ($originalMovement, $cancelSource, $createdBy, $movedAt, $note) {
            $lot = StockLot::where('id', $originalMovement->stock_lot_id)->lockForUpdate()->first();
            $reversalQty = -$originalMovement->quantity;
            $newQty = $lot->quantity + $reversalQty;

            if ($reversalQty < 0 && $newQty < 0 && ! config('inventory.allow_negative', false)) {
                throw new \RuntimeException(
                    "Không thể hủy: tồn không đủ. Hiện tại: {$lot->quantity}, cần xuất: ".abs($reversalQty)
                );
            }

            $lot->quantity = $newQty;
            $lot->last_movement_at = $movedAt ?? now();
            $lot->save();

            $reversalType = $this->getReversalType($originalMovement->type);

            $movement = StockMovement::create([
                'moved_at' => $movedAt ?? now(),
                'product_id' => $originalMovement->product_id,
                'warehouse_id' => $originalMovement->warehouse_id,
                'stock_lot_id' => $originalMovement->stock_lot_id,
                'type' => $reversalType,
                'quantity' => $reversalQty,
                'unit_cost' => $originalMovement->unit_cost,
                'total_cost' => Money::neg((string) $originalMovement->total_cost),
                'balance_after' => $newQty,
                'source_type' => get_class($cancelSource),
                'source_id' => $cancelSource->id,
                'source_line_id' => null,
                'reversal_of_id' => $originalMovement->id,
                'note' => $note ?? "Đảo bút toán #{$originalMovement->id}",
                'created_by' => $createdBy,
            ]);

            if ($originalMovement->quantity > 0) {
                $product = Product::where('id', $originalMovement->product_id)->lockForUpdate()->first();
                $this->recalculateAverageCost($product);
            }

            return $movement;
        });
    }

    protected function updateMovingAverageCost(Product $product, int $quantityIn, string $unitCost): void
    {
        $totalStock = $product->lots()->sum('quantity');
        $oldAvg = (string) $product->average_cost;

        if ($totalStock <= 0) {
            $newAvg = $unitCost;
        } else {
            $oldValue = Money::mul($oldAvg, (string) $totalStock, 8);
            $newValue = Money::mul($unitCost, (string) $quantityIn, 8);
            $totalValue = Money::add($oldValue, $newValue);
            $totalQty = $totalStock + $quantityIn;
            $newAvg = Money::div($totalValue, (string) $totalQty, 8);
        }

        $product->average_cost = Money::round($newAvg, 4);
        $product->save();
    }

    protected function recalculateAverageCost(Product $product): void
    {
        $movements = StockMovement::where('product_id', $product->id)
            ->where('quantity', '>', 0)
            ->whereNull('reversal_of_id')
            ->orderBy('moved_at')
            ->orderBy('id')
            ->get();

        $runningQty = 0;
        $runningAvg = '0';

        foreach ($movements as $m) {
            if ($runningQty <= 0) {
                $runningAvg = $m->unit_cost;
                $runningQty = $m->quantity;
            } else {
                $oldValue = Money::mul($runningAvg, (string) $runningQty, 8);
                $newValue = Money::mul((string) $m->unit_cost, (string) $m->quantity, 8);
                $totalValue = Money::add($oldValue, $newValue);
                $totalQty = $runningQty + $m->quantity;
                $runningAvg = Money::div($totalValue, (string) $totalQty, 8);
                $runningQty = $totalQty;
            }
        }

        $product->average_cost = Money::round($runningAvg, 4);
        $product->save();
    }

    protected function getReversalType(MovementType $originalType): MovementType
    {
        return match ($originalType) {
            MovementType::PurchaseIn => MovementType::PurchaseCancel,
            MovementType::SaleOut => MovementType::SaleCancel,
            MovementType::AdjustmentIn, MovementType::AdjustmentOut, MovementType::IssueOut => MovementType::AdjustmentCancel,
            default => $originalType,
        };
    }

    public function getStock(int $productId, int $warehouseId): int
    {
        return (int) StockLot::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->sum('quantity');
    }

    public function getLotStock(
        int $productId,
        int $warehouseId,
        string $lotCode,
        string $shadeCode,
        string $caliberCode
    ): int {
        $lot = StockLot::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->where('lot_code', $lotCode)
            ->where('shade_code', $shadeCode)
            ->where('caliber_code', $caliberCode)
            ->first();

        return $lot ? $lot->quantity : 0;
    }
}
