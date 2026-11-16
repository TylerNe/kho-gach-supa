<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ReceiptLineRequest;
use App\Http\Requests\Inventory\ReceiptRequest;
use App\Http\Requests\Inventory\InventoryActionRequest;
use App\Services\Inventory\Inventory;
use App\Services\Inventory\Purchases;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReceiptController extends Controller
{
    public function index(Request $request, Purchases $purchases)
    {
        return view('inventory.receipts', ['receipts' => $purchases->listing($request->user()->store_id, Gate::allows('manage-store'))]);
    }

    public function create(Request $request, Purchases $purchases)
    {
        return view('inventory.receipt-form', ['receipt' => null, 'suppliers' => $purchases->options($request->user()->store_id, 'suppliers')]);
    }

    public function store(ReceiptRequest $request, Purchases $purchases)
    {
        $id = $purchases->create($request->user()->store_id, $request->user()->id, $request->validated());
        return redirect()->route('inventory.receipts.show', $id)->with('success', 'Đã tạo phiếu nháp.');
    }

    public function show(Request $request, string $receipt, Purchases $purchases)
    {
        $store = $request->user()->store_id; $owner = Gate::allows('manage-store');
        return view('inventory.receipt-show', ['receipt' => $purchases->find($store, $receipt, $owner), 'lines' => $purchases->lines($store, $receipt, $owner), 'products' => $purchases->options($store, 'products'), 'owner' => $owner]);
    }

    public function edit(Request $request, string $receipt, Purchases $purchases)
    {
        $store = $request->user()->store_id;
        return view('inventory.receipt-form', ['receipt' => $purchases->find($store, $receipt, Gate::allows('manage-store')), 'suppliers' => $purchases->options($store, 'suppliers')]);
    }

    public function update(ReceiptRequest $request, string $receipt, Purchases $purchases)
    {
        $purchases->update($request->user()->store_id, $receipt, $request->validated());
        return redirect()->route('inventory.receipts.show', $receipt)->with('success', 'Đã lưu phiếu nháp.');
    }

    public function line(ReceiptLineRequest $request, string $receipt, Purchases $purchases)
    {
        $purchases->saveLine($request->user()->store_id, $receipt, $request->validated(), Gate::allows('manage-store'));
        return redirect()->route('inventory.receipts.show', $receipt)->with('success', 'Đã lưu dòng hàng.');
    }

    public function deleteLine(Request $request, string $receipt, string $line, Purchases $purchases)
    {
        $purchases->deleteLine($request->user()->store_id, $receipt, $line);
        return redirect()->route('inventory.receipts.show', $receipt)->with('success', 'Đã bỏ dòng hàng.');
    }

    public function confirm(InventoryActionRequest $request, string $receipt, Inventory $inventory)
    {
        $inventory->perform($request->user()->store_id, $request->user()->id, $receipt, 'confirm', $request->validated('idempotency_key'));
        return redirect()->route('inventory.receipts.show', $receipt)->with('success', 'Đã xác nhận phiếu nhập.');
    }

    public function cancel(InventoryActionRequest $request, string $receipt, Inventory $inventory)
    {
        $inventory->perform($request->user()->store_id, $request->user()->id, $receipt, 'cancel', $request->validated('idempotency_key'), $request->validated('reason'));
        return redirect()->route('inventory.receipts.show', $receipt)->with('success', 'Đã hủy phiếu nhập.');
    }

    public function destroy(Request $request, string $receipt, Purchases $purchases)
    {
        $purchases->deleteDraft($request->user()->store_id, $receipt);
        return redirect()->route('inventory.receipts.index')->with('success', 'Đã xóa phiếu nháp.');
    }
}
