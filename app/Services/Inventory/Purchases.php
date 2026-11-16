<?php

namespace App\Services\Inventory;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Purchases
{
    private const RECEIPT_FIELDS = ['id', 'store_id', 'supplier_id', 'receipt_number', 'status', 'receipt_date', 'notes', 'created_by', 'confirmed_at', 'cancelled_at', 'cancellation_reason', 'created_at', 'updated_at'];
    private const LINE_FIELDS = ['id', 'store_id', 'receipt_id', 'product_id', 'quantity', 'unit', 'square_meters_per_piece', 'pieces_per_box', 'quantity_m2', 'lot_color_note', 'sort_order', 'created_at', 'updated_at'];

    private function authorize(string $store): void
    {
        Gate::authorize('access-store', $store);
        Gate::authorize('manage-purchase-draft');
    }

    public function listing(string $store, bool $owner)
    {
        $this->authorize($store);
        if ($owner) Gate::authorize('manage-store');
        $fields = self::RECEIPT_FIELDS;
        if ($owner) $fields[] = 'total_amount';
        return DB::table('purchase_receipts')->where('store_id', $store)->select($fields)->orderByDesc('created_at')->paginate(25);
    }

    public function find(string $store, string $id, bool $owner): object
    {
        $this->authorize($store);
        if ($owner) Gate::authorize('manage-store');
        $fields = self::RECEIPT_FIELDS;
        if ($owner) $fields[] = 'total_amount';
        return DB::table('purchase_receipts')->where('store_id', $store)->where('id', $id)->select($fields)->first() ?? abort(404);
    }

    public function lines(string $store, string $id, bool $owner)
    {
        $this->find($store, $id, $owner);
        $fields = self::LINE_FIELDS;
        if ($owner) array_push($fields, 'unit_price', 'line_amount');
        return DB::table('purchase_receipt_lines')->where('store_id', $store)->where('receipt_id', $id)->select($fields)->orderBy('sort_order')->get();
    }

    public function options(string $store, string $table)
    {
        $this->authorize($store);
        abort_unless(in_array($table, ['suppliers', 'products'], true), 404);
        return DB::table($table)->where('store_id', $store)->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get();
    }

    public function create(string $store, string $actor, array $data): string
    {
        $this->authorize($store);
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return DB::transaction(function () use ($store, $actor, $data) {
                    $this->supplier($store, $data['supplier_id']);
                    $id = (string) Str::uuid();
                    DB::table('purchase_receipts')->insert(['id' => $id, 'store_id' => $store, 'supplier_id' => $data['supplier_id'], 'receipt_number' => 'PN-'.Str::uuid(), 'status' => 'draft', 'receipt_date' => $data['receipt_date'], 'notes' => $data['notes'] ?? null, 'created_by' => $actor, 'created_at' => now(), 'updated_at' => now()]);
                    return $id;
                });
            } catch (QueryException $e) {
                if (($e->errorInfo[0] ?? '') !== '23505' || ! str_contains($e->getMessage(), 'purchase_receipts_store_id_receipt_number_unique') || $attempt === 2) throw $e;
            }
        }
        throw new \RuntimeException('Không thể sinh số phiếu.');
    }

    public function update(string $store, string $id, array $data): void
    {
        $this->authorize($store);
        DB::transaction(function () use ($store, $id, $data) {
            $this->lockDraft($store, $id);
            $this->supplier($store, $data['supplier_id']);
            DB::table('purchase_receipts')->where('store_id', $store)->where('id', $id)->update(['supplier_id' => $data['supplier_id'], 'receipt_date' => $data['receipt_date'], 'notes' => $data['notes'] ?? null, 'updated_at' => now()]);
        });
    }

    public function saveLine(string $store, string $receiptId, array $data, bool $owner): void
    {
        $this->authorize($store);
        if ($owner) Gate::authorize('manage-store');
        DB::transaction(function () use ($store, $receiptId, $data, $owner) {
            $this->lockDraft($store, $receiptId);
            $product = DB::table('products')->where('store_id', $store)->where('id', $data['product_id'])->where('is_active', true)->select('id', 'square_meters_per_piece', 'pieces_per_box')->first();
            if (! $product) throw ValidationException::withMessages(['product_id' => 'Sản phẩm không tồn tại hoặc đã ngừng hoạt động.']);
            $quantity = Decimal::input((string) $data['quantity'], 18, 4, 'quantity', true);
            $area = Decimal::area($quantity, $data['unit'], (string) $product->square_meters_per_piece, (string) $product->pieces_per_box);
            $query = DB::table('purchase_receipt_lines')->where('store_id', $store)->where('receipt_id', $receiptId)->where('product_id', $product->id);
            $old = $query->select(self::LINE_FIELDS)->first();
            $changed = ! $old || bccomp((string) $old->quantity, $quantity, 4) !== 0 || $old->unit !== $data['unit'] || bccomp((string) $old->square_meters_per_piece, (string) $product->square_meters_per_piece, 8) !== 0 || bccomp((string) $old->pieces_per_box, (string) $product->pieces_per_box, 4) !== 0;
            $values = ['quantity' => $quantity, 'unit' => $data['unit'], 'square_meters_per_piece' => (string) $product->square_meters_per_piece, 'pieces_per_box' => (string) $product->pieces_per_box, 'quantity_m2' => $area, 'lot_color_note' => $data['lot_color_note'] ?? null, 'updated_at' => now()];
            if ($owner && isset($data['unit_price']) && $data['unit_price'] !== '') {
                $price = Decimal::input((string) $data['unit_price'], 28, 8, 'unit_price');
                $values['unit_price'] = $price;
                $values['line_amount'] = Decimal::fit(Decimal::round(bcmul($quantity, $price, 12), 8), 32, 8, 'unit_price');
            } elseif ($changed || $owner) {
                $values['unit_price'] = null;
                $values['line_amount'] = null;
            }
            if ($old) {
                $query->update($values);
            } else {
                DB::table('purchase_receipt_lines')->insert($values + ['id' => (string) Str::uuid(), 'store_id' => $store, 'receipt_id' => $receiptId, 'product_id' => $product->id, 'sort_order' => 0, 'created_at' => now()]);
            }
            DB::table('purchase_receipts')->where('store_id', $store)->where('id', $receiptId)->update(['total_amount' => null, 'updated_at' => now()]);
        });
    }

    public function deleteLine(string $store, string $receiptId, string $line): void
    {
        $this->authorize($store);
        DB::transaction(function () use ($store, $receiptId, $line) {
            $this->lockDraft($store, $receiptId);
            abort_unless(DB::table('purchase_receipt_lines')->where('store_id', $store)->where('receipt_id', $receiptId)->where('id', $line)->delete(), 404);
            DB::table('purchase_receipts')->where('store_id', $store)->where('id', $receiptId)->update(['total_amount' => null, 'updated_at' => now()]);
        });
    }

    public function deleteDraft(string $store, string $id): void
    {
        $this->authorize($store);
        DB::transaction(function () use ($store, $id) {
            $this->lockDraft($store, $id);
            abort_if(DB::table('inventory_operations')->where('store_id', $store)->where('receipt_id', $id)->exists(), 409);
            DB::table('purchase_receipt_lines')->where('store_id', $store)->where('receipt_id', $id)->delete();
            DB::table('purchase_receipts')->where('store_id', $store)->where('id', $id)->delete();
        });
    }

    private function lockDraft(string $store, string $id): object
    {
        $receipt = DB::table('purchase_receipts')->where('store_id', $store)->where('id', $id)->select(['id', 'status'])->lockForUpdate()->first() ?? abort(404);
        if ($receipt->status !== 'draft') throw ValidationException::withMessages(['receipt' => 'Chỉ được sửa hoặc xóa phiếu nháp.']);
        return $receipt;
    }

    private function supplier(string $store, string $id): void
    {
        if (! DB::table('suppliers')->where('store_id', $store)->where('id', $id)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['supplier_id' => 'Nhà cung cấp không tồn tại hoặc đã ngừng hoạt động.']);
        }
    }
}
