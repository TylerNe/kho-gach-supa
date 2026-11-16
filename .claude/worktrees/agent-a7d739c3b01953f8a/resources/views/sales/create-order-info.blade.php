{{-- Order Information Form --}}
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 bg-slate-50 px-5 py-3">
        <h3 class="text-sm font-semibold text-slate-900">Thông tin đơn</h3>
    </div>
    <div class="space-y-3 p-4">
        <div>
            <label class="block text-xs font-medium text-slate-700">Kho hàng <span class="text-rose-500">*</span></label>
            <select name="warehouse_id" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                <option value="">Chọn kho</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected($warehouse->is_default ?? false)>
                        {{ $warehouse->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700">Ngày bán <span class="text-rose-500">*</span></label>
            <input type="date" name="sold_at" value="{{ now()->format('Y-m-d') }}" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700">Ghi chú</label>
            <textarea name="notes" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500"></textarea>
        </div>
    </div>
</div>
