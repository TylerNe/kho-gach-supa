{{-- Customer Information Form --}}
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 bg-slate-50 px-5 py-3">
        <h3 class="text-sm font-semibold text-slate-900">Khách hàng</h3>
    </div>
    <div class="space-y-3 p-4">
        <div>
            <label class="block text-xs font-medium text-slate-700">Chọn khách hàng</label>
            <select name="customer_id" x-model="customerId" @change="onCustomerChange" class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                <option value="">Khách lẻ</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" data-name="{{ $customer->name }}" data-phone="{{ $customer->phone }}" data-address="{{ $customer->address }}">
                        {{ $customer->name }} @if($customer->phone) - {{ $customer->phone }} @endif
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700">Tên <span class="text-rose-500">*</span></label>
            <input type="text" name="customer_name" x-model="customerName" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700">Số điện thoại</label>
            <input type="text" name="customer_phone" x-model="customerPhone" class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700">Địa chỉ</label>
            <textarea name="customer_address" x-model="customerAddress" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500"></textarea>
        </div>
    </div>
</div>
