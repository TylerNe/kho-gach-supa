<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Tạo đơn hàng mới</h2>
                <p class="mt-1 text-sm text-slate-500">Nhập thông tin đơn hàng và sản phẩm</p>
            </div>
            <a href="{{ route('sales.index') }}" class="rounded-xl bg-slate-600 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                Quay lại
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('sales.store') }}" x-data="saleForm()">
                @csrf
                
                <div class="mb-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 bg-slate-50 px-6 py-4">
                        <h3 class="font-semibold text-slate-900">Thông tin khách hàng</h3>
                    </div>
                    <div class="grid gap-5 p-6 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700">Khách hàng</label>
                            <select name="customer_id" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">
                                <option value="">Khách lẻ</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}">
                                        {{ $customer->name }} @if($customer->phone) - {{ $customer->phone }} @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Tên khách hàng <span class="text-rose-500">*</span></label>
                            <input type="text" name="customer_name" value="{{ old('customer_name') }}" required class="mt-1 block w-full rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Số điện thoại</label>
                            <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700">Địa chỉ</label>
                            <textarea name="customer_address" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">{{ old('customer_address') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Kho hàng <span class="text-rose-500">*</span></label>
                            <select name="warehouse_id" required class="mt-1 block w-full rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">
                                <option value="">Chọn kho</option>
                                @foreach($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" @selected($warehouse->is_default ?? false)>{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Ngày bán <span class="text-rose-500">*</span></label>
                            <input type="datetime-local" name="sold_at" value="{{ old('sold_at', now()->format('Y-m-d\TH:i')) }}" required class="mt-1 block w-full rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700">Ghi chú</label>
                            <textarea name="note" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 focus:border-orange-500 focus:ring-orange-500">{{ old('note') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="mb-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-6 py-4">
                        <h3 class="font-semibold text-slate-900">Sản phẩm</h3>
                        <button type="button" @click="addItem()" class="inline-flex items-center gap-2 rounded-lg bg-emerald-500 px-3 py-1.5 text-sm font-medium text-white hover:bg-emerald-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Thêm sản phẩm
                        </button>
                    </div>
                    <div class="p-6">
                        <template x-if="items.length === 0">
                            <div class="py-8 text-center text-slate-500">
                                <svg class="mx-auto h-12 w-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                                <p class="mt-2">Chưa có sản phẩm. Nhấn "Thêm sản phẩm" để bắt đầu.</p>
                            </div>
                        </template>

                        <div class="space-y-4">
                            <template x-for="(item, index) in items" :key="index">
                                <div class="grid gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-12">
                                    <div class="sm:col-span-5">
                                        <label class="block text-xs font-medium text-slate-700">Sản phẩm</label>
                                        <select x-model="item.product_id" :name="'items[' + index + '][product_id]'" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                                            <option value="">Chọn sản phẩm</option>
                                            @foreach($products as $product)
                                                <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-slate-700">Số lượng</label>
                                        <input type="number" x-model="item.quantity" :name="'items[' + index + '][quantity]'" step="0.01" min="0.01" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                                    </div>

                                    <div class="sm:col-span-3">
                                        <label class="block text-xs font-medium text-slate-700">Đơn giá (đ)</label>
                                        <input type="number" x-model="item.unit_price" :name="'items[' + index + '][unit_price]'" min="0" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                                    </div>

                                    <div class="flex items-end sm:col-span-2">
                                        <div class="w-full">
                                            <label class="block text-xs font-medium text-slate-700">Thành tiền</label>
                                            <p class="mt-1 rounded-lg bg-slate-100 px-3 py-2 text-right text-sm font-medium text-slate-900" x-text="formatNumber(item.quantity * item.unit_price) + ' đ'"></p>
                                        </div>
                                        <button type="button" @click="removeItem(index)" class="ml-2 rounded-lg bg-rose-500 p-2 text-white hover:bg-rose-600">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="mt-6 flex justify-end">
                            <div class="w-full max-w-sm space-y-2 rounded-lg bg-slate-50 p-4">
                                <div class="flex justify-between text-lg">
                                    <span class="font-semibold text-slate-900">Tổng tiền:</span>
                                    <span class="font-bold text-orange-600" x-text="formatNumber(calculateTotal()) + ' đ'"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('sales.index') }}" class="rounded-xl bg-slate-200 px-6 py-2.5 font-semibold text-slate-700 hover:bg-slate-300">
                        Hủy
                    </a>
                    <button type="submit" class="rounded-xl bg-orange-500 px-6 py-2.5 font-semibold text-white hover:bg-orange-600">
                        Tạo đơn hàng
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        function saleForm() {
            return {
                items: [],
                
                addItem() {
                    this.items.push({
                        product_id: '',
                        quantity: 1,
                        unit_price: 0
                    });
                },
                
                removeItem(index) {
                    this.items.splice(index, 1);
                },
                
                calculateTotal() {
                    return this.items.reduce((sum, item) => {
                        return sum + (parseFloat(item.quantity || 0) * parseFloat(item.unit_price || 0));
                    }, 0);
                },
                
                formatNumber(num) {
                    return Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                }
            }
        }
    </script>
    @endpush
</x-app-layout>