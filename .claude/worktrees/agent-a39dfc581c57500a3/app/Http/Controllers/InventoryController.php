<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\MovementType;
use App\Enums\Unit;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\Warehouse;
use App\Services\DocumentNumberService;
use App\Services\InventoryService;
use App\Support\Money;
use App\Support\Units;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $warehouses = Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();
        $warehouseId = (int) ($request->integer('warehouse_id') ?: $warehouses->first()?->id);

        $products = Product::active()
            ->with('category')
            ->withSum(['lots as warehouse_stock' => fn ($query) => $query->where('warehouse_id', $warehouseId)], 'quantity')
            ->search($request->string('q')->toString())
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.index', compact('products', 'warehouses', 'warehouseId'));
    }

    public function receive(): View
    {
        return view('inventory.receive', [
            'products' => Product::active()->orderBy('name')->get(),
            'warehouses' => Warehouse::where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeReceipt(
        Request $request,
        InventoryService $inventory,
        DocumentNumberService $numbers,
    ): RedirectResponse {
        $data = $request->validate([
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'lot_code' => ['required', 'string', 'max:50'],
            'shade_code' => ['required', 'string', 'max:30'],
            'caliber_code' => ['required', 'string', 'max:30'],
            'unit' => ['required', 'in:piece,box,m2'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'received_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $product = Product::active()->findOrFail($data['product_id']);
        $unit = Unit::from($data['unit']);
        // Form nhập giá theo nghìn đồng: 100 = 100.000 VNĐ, 1000 = 1.000.000 VNĐ.
        $data['unit_cost'] = Money::mul((string) $data['unit_cost'], '1000');

        try {
            $quantity = Units::toPieces(
                $unit,
                $data['quantity'],
                (int) $product->pieces_per_box,
                (string) $product->m2_per_box,
            );
            $unitCost = Units::pricePerPiece(
                (string) $data['unit_cost'],
                $unit,
                (int) $product->pieces_per_box,
                (string) $product->m2_per_box,
            );
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['quantity' => $exception->getMessage()]);
        }

        $receivedAt = isset($data['received_at'])
            ? Carbon::parse($data['received_at'])
            : now();

        DB::transaction(function () use ($data, $numbers, $receivedAt, $request, $inventory, $product, $quantity, $unitCost) {
            $receipt = StockAdjustment::create([
                'code' => $numbers->forStockAdjustment($receivedAt),
                'type' => 'receive',
                'warehouse_id' => $data['warehouse_id'],
                'status' => DocumentStatus::Confirmed,
                'adjusted_at' => $receivedAt,
                'reason' => 'Nhập kho nhanh',
                'note' => $data['note'] ?? null,
                'created_by' => $request->user()->id,
                'confirmed_at' => now(),
                'confirmed_by' => $request->user()->id,
            ]);

            $movement = $inventory->receive(
                product: $product,
                warehouseId: (int) $data['warehouse_id'],
                lotCode: $data['lot_code'],
                shadeCode: $data['shade_code'],
                caliberCode: $data['caliber_code'],
                quantity: $quantity,
                unitCost: $unitCost,
                type: MovementType::AdjustmentIn,
                source: $receipt,
                sourceLineId: null,
                createdBy: $request->user()->id,
                movedAt: $receivedAt,
                note: $data['note'] ?? 'Nhập kho nhanh',
            );

            $receipt->items()->create([
                'product_id' => $product->id,
                'stock_lot_id' => $movement->stock_lot_id,
                'lot_code' => $data['lot_code'],
                'shade_code' => $data['shade_code'],
                'caliber_code' => $data['caliber_code'],
                'system_quantity' => $movement->balance_after - $movement->quantity,
                'counted_quantity' => $movement->balance_after,
                'quantity' => $movement->quantity,
                'unit_cost' => $movement->unit_cost,
                'note' => $data['note'] ?? null,
            ]);
        });

        return redirect()
            ->route('inventory.index', ['warehouse_id' => $data['warehouse_id']])
            ->with('success', "Đã nhập {$data['quantity']} {$unit->label()} ({$quantity} viên) {$product->name} vào kho.");
    }
}