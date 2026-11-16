{{-- Shopping Cart --}}
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 bg-slate-50 px-5 py-3 flex items-center justify-between">
        <h3 class="text-sm font-semibold text-slate-900">Giỏ hàng</h3>
        <span class="rounded-full bg-orange-100 px-2 py-0.5 text-xs font-semibold text-orange-700" x-text="items.length + ' sp'"></span>
    </div>
    <div class="max-h-96 overflow-y-auto">
        <template x-if="items.length === 0">
            <div class="flex flex-col items-center justify-center py-8 text-center">
                <svg class="h-12 w-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <p class="mt-2 text-sm text-slate-500">Chưa có sản phẩm</p>
            </div>
        </template>

        <div class="divide-y divide-slate-100">
            <template x-for="(item, index) in items" :key="index">
                <div class="p-3">
                    <input type="hidden" :name="'items['+index+'][product_id]'" :value="item.product_id">
                    <input type="hidden" :name="'items['+index+'][quantity]'" :value="item.quantity">
                    <input type="hidden" :name="'items['+index+'][unit_price]'" :value="item.unit_price">
                    
                    <div class="flex gap-3">
                        <img :src="item.thumbnail || '/images/no-image.png'" :alt="item.name" class="h-14 w-14 rounded-lg border border-slate-200 object-cover" onerror="this.src='/images/no-image.png'">
                        
                        <div class="flex-1 min-w-0">
                            <h5 class="text-sm font-semibold text-slate-900 truncate" x-text="item.name"></h5>
                            <p class="text-xs text-slate-500" x-text="item.sku"></p>
                            
                            <div class="mt-2 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="decrementQty(index)" class="rounded bg-slate-100 p-1 hover:bg-slate-200">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                                    </button>
                                    <input type="number" x-model.number="item.quantity" min="1" class="w-14 rounded border-slate-300 p-1 text-center text-xs">
                                    <button type="button" @click="incrementQty(index)" class="rounded bg-slate-100 p-1 hover:bg-slate-200">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    </button>
                                </div>
                                
                                <button type="button" @click="removeItem(index)" class="text-rose-500 hover:text-rose-700">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                            
                            <div class="mt-1 flex items-center justify-between text-xs">
                                <span class="text-slate-600" x-text="formatNumber(item.unit_price) + ' đ'"></span>
                                <span class="font-semibold text-slate-900" x-text="formatNumber(item.quantity * item.unit_price) + ' đ'"></span>
                            </div>
                            
                            <template x-if="item.quantity > item.stock && item.stock > 0">
                                <p class="mt-1 text-xs text-amber-600">⚠️ Tồn kho: <span x-text="item.stock"></span> viên</p>
                            </template>
                            <template x-if="item.stock === 0">
                                <p class="mt-1 text-xs text-rose-600">⚠️ Hết hàng</p>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Total --}}
    <div class="border-t border-slate-100 bg-slate-50 p-4">
        <div class="flex items-center justify-between">
            <span class="font-semibold text-slate-900">Tổng tiền:</span>
            <span class="text-xl font-bold text-orange-600" x-text="formatNumber(calculateTotal()) + ' đ'"></span>
        </div>
    </div>
</div>
