<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\SupplierRequest;
use App\Services\Inventory\Suppliers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SupplierController extends Controller
{
    public function index(Request $request, Suppliers $suppliers)
    {
        return view('inventory.suppliers', ['suppliers' => $suppliers->listing($request->user()->store_id)]);
    }

    public function store(SupplierRequest $request, Suppliers $suppliers)
    {
        $suppliers->save($request->user()->store_id, $request->validated());
        return redirect()->route('inventory.suppliers.index')->with('success', 'Đã tạo nhà cung cấp.');
    }

    public function edit(Request $request, string $supplier, Suppliers $suppliers)
    {
        Gate::authorize('manage-store');
        return view('inventory.supplier-form', ['supplier' => $suppliers->find($request->user()->store_id, $supplier)]);
    }

    public function update(SupplierRequest $request, string $supplier, Suppliers $suppliers)
    {
        $suppliers->save($request->user()->store_id, $request->validated(), $supplier);
        return redirect()->route('inventory.suppliers.index')->with('success', 'Đã lưu nhà cung cấp.');
    }

    public function destroy(Request $request, string $supplier, Suppliers $suppliers)
    {
        $suppliers->deactivate($request->user()->store_id, $supplier);
        return redirect()->route('inventory.suppliers.index')->with('success', 'Đã vô hiệu hóa nhà cung cấp.');
    }
}
