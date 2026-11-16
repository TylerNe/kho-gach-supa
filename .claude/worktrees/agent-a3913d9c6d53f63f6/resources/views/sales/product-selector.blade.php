{{-- Product Selector with Image Cards --}}
<div x-data="{ 
    searchTerm: '',
    selectedCategory: '',
    selectedSize: '',
    get filteredProducts() {
        let filtered = this.allProducts;
        
        if (this.searchTerm) {
            const term = this.searchTerm.toLowerCase();
            filtered = filtered.filter(p => 
                p.name.toLowerCase().includes(term) ||
                p.sku.toLowerCase().includes(term) ||
                (p.size && p.size.toLowerCase().includes(term)) ||
                (p.color && p.color.toLowerCase().includes(term))
            );
        }
        
        if (this.selectedCategory) {
            filtered = filtered.filter(p => p.category_name === this.selectedCategory);
        }
        
        if (this.selectedSize) {
            filtered = filtered.filter(p => p.size === this.selectedSize);
        }
        
        return filtered;
    }
}" x-init="allProducts = {{ json_encode($products->map(fn($p) => [
    'id' => $p->id,
    'sku' => $p->sku,
    'name' => $p->name,
    'size' => $p->size,
    'color' => $p->color,
    'category_name' => $p->category?->name,
    'thumbnail' => $p->thumbnailUrl(),
    'retail_price' => (float) $p->retail_price,
    'stock' => (int) ($p->lots_sum_quantity ?? 0),
    'pieces_per_box' => $p->pieces_per_box,
    'm2_per_box' => (float) $p->m2_per_box,
    'price_unit' => $p->price_unit->value
])->values()) }}">
    
    {{-- Search & Filters --}}
    <div class="mb-4 space-y-3">
        {{-- Search Input --}}
        <div class="relative">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <input 
                type="text" 
                x-model="searchTerm" 
                placeholder="Tìm theo tên sản phẩm, mã SKU, kích thước, màu sắc..." 
                class="w-full rounded-lg border-slate-300 pl-10 pr-10 text-sm focus:border-orange-500 focus:ring-orange-500">
            <button 
                type="button" 
                x-show="searchTerm" 
                @click="searchTerm = ''" 
                class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        
        {{-- Filters Row --}}
        <div class="flex flex-wrap gap-2">
            {{-- Category Filter --}}
            <div class="flex-1 min-w-[200px]">
                <label class="mb-1 block text-xs font-medium text-slate-600">Nhóm sản phẩm</label>
                <select 
                    x-model="selectedCategory" 
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500"
                    :class="selectedCategory ? 'border-orange-400 bg-orange-50' : ''">
                    <option value="">-- Chọn nhóm --</option>
                    @foreach($products->pluck('category.name')->unique()->filter()->sort() as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            
            {{-- Size Filter --}}
            <div class="flex-1 min-w-[180px]">
                <label class="mb-1 block text-xs font-medium text-slate-600">Kích thước</label>
                <select 
                    x-model="selectedSize" 
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500"
                    :class="selectedSize ? 'border-orange-400 bg-orange-50' : ''">
                    <option value="">-- Chọn kích thước --</option>
                    @foreach($products->pluck('size')->unique()->filter()->sort() as $size)
                        <option value="{{ $size }}">{{ $size }}</option>
                    @endforeach
                </select>
            </div>
            
            {{-- Clear Filters Button --}}
            <div class="flex items-end">
                <button 
                    type="button" 
                    x-show="searchTerm || selectedCategory || selectedSize"
                    @click="searchTerm = ''; selectedCategory = ''; selectedSize = ''" 
                    class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    <svg class="inline-block h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Xóa bộ lọc
                </button>
            </div>
        </div>
        
        {{-- Active Filters Summary --}}
        <div x-show="searchTerm || selectedCategory || selectedSize" class="flex items-center gap-2 text-xs text-slate-600">
            <span>Đang lọc:</span>
            <span x-show="searchTerm" class="rounded-full bg-blue-100 px-2 py-1 text-blue-700">
                Tìm kiếm: "<span x-text="searchTerm"></span>"
            </span>
            <span x-show="selectedCategory" class="rounded-full bg-emerald-100 px-2 py-1 text-emerald-700">
                Nhóm: <span x-text="selectedCategory"></span>
            </span>
            <span x-show="selectedSize" class="rounded-full bg-purple-100 px-2 py-1 text-purple-700">
                Kích thước: <span x-text="selectedSize"></span>
            </span>
            <span class="rounded-full bg-slate-100 px-2 py-1 text-slate-700">
                <span x-text="filteredProducts.length"></span> sản phẩm
            </span>
        </div>
    </div>
    
    {{-- Product Grid --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5" style="max-height: 60vh; overflow-y: auto; padding-right: 4px;">
        <template x-for="product in filteredProducts" :key="product.id">
            <div 
                @click="addProductToOrder(product)" 
                class="group cursor-pointer overflow-hidden rounded-xl border border-slate-200 bg-white transition-all hover:border-orange-400 hover:shadow-md">
                
                {{-- Product Image --}}
                <div class="aspect-square overflow-hidden bg-slate-50">
                    <img 
                        :src="product.thumbnail || '/images/no-image.png'" 
                        :alt="product.name" 
                        class="h-full w-full object-cover transition-transform group-hover:scale-105" 
                        loading="lazy"
                        onerror="this.src='/images/no-image.png'">
                </div>
                
                {{-- Product Info --}}
                <div class="p-3">
                    <p class="text-xs font-medium text-slate-500" x-text="product.sku"></p>
                    <h4 class="mt-1 line-clamp-2 text-sm font-semibold text-slate-900" x-text="product.name"></h4>
                    
                    <div class="mt-2 flex items-baseline justify-between">
                        <span class="text-sm font-bold text-orange-600" x-text="formatNumber(product.retail_price) + ' đ'"></span>
                        <span 
                            class="text-xs" 
                            :class="product.stock > 0 ? 'text-emerald-600' : 'text-rose-500'"
                            x-text="product.stock + ' viên'"></span>
                    </div>
                    
                    <template x-if="product.size || product.color">
                        <p class="mt-1 text-xs text-slate-400">
                            <span x-show="product.size" x-text="product.size"></span>
                            <span x-show="product.size && product.color"> · </span>
                            <span x-show="product.color" x-text="product.color"></span>
                        </p>
                    </template>
                </div>
            </div>
        </template>
        
        {{-- Empty State --}}
        <template x-if="filteredProducts.length === 0">
            <div class="col-span-full flex flex-col items-center justify-center py-12">
                <svg class="h-16 w-16 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <p class="mt-3 text-sm text-slate-500">Không tìm thấy sản phẩm phù hợp</p>
            </div>
        </template>
    </div>
</div>
