<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AdjustmentActionRequest;
use App\Http\Requests\Inventory\AdjustmentLineRequest;
use App\Http\Requests\Inventory\AdjustmentRequest;
use App\Services\Inventory\Adjustments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdjustmentController extends Controller
{
    public function index(Request $request, Adjustments $service)
    {
        return view('inventory.adjustments', ['adjustments' => $service->listing($request->user()->store_id)]);
    }

    public function create(Request $request, Adjustments $service)
    {
        Gate::authorize('manage-store');
        return view('inventory.adjustment-form', ['adjustment' => null]);
    }

    public function store(AdjustmentRequest $request, Adjustments $service)
    {
        $id = $service->save($request->user()->store_id, $request->user()->id, $request->validated());
        return redirect()->route('inventory.adjustments.show', $id)->with('success', 'Đã tạo phiếu điều chỉnh nháp.');
    }

    public function show(Request $request, string $adjustment, Adjustments $service)
    {
        $store = $request->user()->store_id;
        return view('inventory.adjustment-show', ['adjustment' => $service->find($store, $adjustment), 'lines' => $service->lines($store, $adjustment), 'products' => $service->products($store), 'baseline' => $service->baseline($store, $adjustment), 'cancellationKey' => $service->cancellationKey($store, $request->user()->id, $adjustment)]);
    }

    public function edit(Request $request, string $adjustment, Adjustments $service)
    {
        return view('inventory.adjustment-form', ['adjustment' => $service->find($request->user()->store_id, $adjustment)]);
    }

    public function update(AdjustmentRequest $request, string $adjustment, Adjustments $service)
    {
        $service->save($request->user()->store_id, $request->user()->id, $request->validated(), $adjustment);
        return redirect()->route('inventory.adjustments.show', $adjustment)->with('success', 'Đã lưu phiếu nháp.');
    }

    public function line(AdjustmentLineRequest $request, string $adjustment, Adjustments $service)
    {
        $service->saveLine($request->user()->store_id, $adjustment, $request->validated());
        return redirect()->route('inventory.adjustments.show', $adjustment)->with('success', 'Đã lưu dòng điều chỉnh.');
    }

    public function deleteLine(Request $request, string $adjustment, string $line, Adjustments $service)
    {
        $service->deleteLine($request->user()->store_id, $adjustment, $line);
        return redirect()->route('inventory.adjustments.show', $adjustment)->with('success', 'Đã bỏ dòng nháp.');
    }

    public function confirm(AdjustmentActionRequest $request, string $adjustment, Adjustments $service)
    {
        $service->confirm($request->user()->store_id, $request->user()->id, $adjustment, $request->validated('idempotency_key'), $request->validated('baseline'));
        return redirect()->route('inventory.adjustments.show', $adjustment)->with('success', 'Đã chốt điều chỉnh tồn kho.');
    }

    public function cancel(AdjustmentActionRequest $request, string $adjustment, Adjustments $service)
    {
        $service->cancel($request->user()->store_id, $request->user()->id, $adjustment, $request->validated('reason'), $request->validated('idempotency_key'));
        return redirect()->route('inventory.adjustments.show', $adjustment)->with('success', 'Đã hủy phiếu nháp.');
    }
}
