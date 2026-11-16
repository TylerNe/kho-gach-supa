<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900">Sản phẩm</h2>
                <p class="mt-1 text-sm text-slate-500">Danh mục hàng hóa và giá bán</p>
            </div>
            <a href="{{ route('products.create') }}" class="rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">
                + Thêm sản phẩm
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-5 sm:px-6 lg:px-8">
            {{-- Search & Filters --}}
            <form method="GET" class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="space-y-4">
                    {{-- Search Input --}}
                    <div class="relative">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                            <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input 
                            name="q" 
                            value="{{ request('q') }}" 
                            placeholder="Tìm theo SKU, tên sản phẩm, thương hiệu, kích thước..." 
                            class="w-full rounded-lg border-slate-300 pl-10 text-sm focus:border-orange-500 focus:ring-orange-500">
                    </div>

                    {{-- Filters Row --}}
                    <div class="flex flex-wrap gap-3">
                        {{-- Category Filter --}}
                        <div class="flex-1 min-w-[200px]">
                            <div class="mb-1 flex items-center justify-between">
                                <label class="block text-xs font-medium text-slate-600">Nhóm sản phẩm</label>
                                <button 
                                    type="button"
                                    onclick="window.location.href='{{ route('product-categories.create') }}'"
                                    class="text-xs font-medium text-orange-600 hover:text-orange-700">
                                    + Tạo nhóm mới
                                </button>
                            </div>
                            <select 
                                name="category" 
                                class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500"
                                style="{{ request('category') ? 'border-color: #fb923c; background-color: #fff7ed;' : '' }}">
                                <option value="">-- Chọn nhóm --</option>
                                @foreach(\App\Models\ProductCategory::orderBy('name')->get() as $category)
                                    <option value="{{ $category->id }}" @selected(request('category') == $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Status Filter --}}
                        <div class="flex-1 min-w-[180px]">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Trạng thái</label>
                            <select 
                                name="status" 
                                class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500"
                                style="{{ request('status') ? 'border-color: #fb923c; background-color: #fff7ed;' : '' }}">
                                <option value="">-- Tất cả trạng thái --</option>
                                <option value="active" @selected(request('status') === 'active')>Đang kinh doanh</option>
                                <option value="inactive" @selected(request('status') === 'inactive')>Ngừng kinh doanh</option>
                            </select>
                        </div>

                        {{-- Size Filter --}}
                        <div class="flex-1 min-w-[180px]">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Kích thước</label>
                            <input 
                                name="size" 
                                value="{{ request('size') }}" 
                                placeholder="VD: 60x60, 80x80..." 
                                class="w-full rounded-lg border-slate-300 text-sm focus:border-orange-500 focus:ring-orange-500"
                                style="{{ request('size') ? 'border-color: #fb923c; background-color: #fff7ed;' : '' }}">
                        </div>

                        {{-- Submit Button --}}
                        <div class="flex items-end">
                            <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                                Lọc
                            </button>
                        </div>
                    </div>


                    {{-- Active Filters --}}
                    @if(request()->hasAny(['q', 'category', 'status', 'size']))
                        <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                            <span class="text-xs font-medium text-slate-500">Đang lọc:</span>
                            
                            @if(request('q'))
                                <a href="{{ request()->fullUrlWithQuery(['q' => null]) }}" 
                                   class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1 text-xs font-medium text-sky-700 hover:bg-sky-100">
                                    <span>Từ khóa: {{ request('q') }}</span>
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </a>
                            @endif

                            @if(request('category'))
                                <a href="{{ request()->fullUrlWithQuery(['category' => null]) }}" 
                                   class="inline-flex items-center gap-1.5 rounded-full bg-orange-50 px-3 py-1 text-xs font-medium text-orange-700 hover:bg-orange-100">
                                    <span>Nhóm: {{ \App\Models\ProductCategory::find(request('category'))?->name }}</span>
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </a>
                            @endif

                            @if(request('status'))
                                <a href="{{ request()->fullUrlWithQuery(['status' => null]) }}" 
                                   class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-100">
                                    <span>{{ request('status') === 'active' ? 'Đang kinh doanh' : 'Ngừng kinh doanh' }}</span>
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </a>
                            @endif

                            @if(request('size'))
                                <a href="{{ request()->fullUrlWithQuery(['size' => null]) }}" 
                                   class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-3 py-1 text-xs font-medium text-purple-700 hover:bg-purple-100">
                                    <span>Kích thước: {{ request('size') }}</span>
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </a>
                            @endif

                            <a href="{{ route('products.index') }}" 
                               class="ml-auto text-xs font-semibold text-slate-500 hover:text-slate-700">
                                Xóa bộ lọc
                            </a>
                        </div>
                    @endif
                </div>
            </form>




            {{-- Products Table --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-slate-900">
                            {{ $products->total() }} sản phẩm
                        </h3>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-100 bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-5 py-3.5" style="width: 80px">Ảnh</th>
                                <th class="px-5 py-3.5">Sản phẩm</th>
                                <th class="px-5 py-3.5">Nhóm</th>
                                <th class="px-5 py-3.5">Đơn vị</th>
                                <th class="px-5 py-3.5 text-right">Giá bán lẻ</th>
                                <th class="px-5 py-3.5 text-right">Tồn kho</th>
                                <th class="px-5 py-3.5">Trạng thái</th>
                                <th class="px-5 py-3.5 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($products as $product)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-4">
                                        @if($product->images->first())
                                            <img src="{{ Storage::url($product->images->first()->path) }}" 
                                                 alt="{{ $product->name }}" 
                                                 class="h-12 w-12 rounded-lg border border-slate-200 object-cover">
                                        @else
                                            <div class="flex h-12 w-12 items-center justify-center rounded-lg border border-slate-200 bg-slate-50">
                                                <svg class="h-6 w-6 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4">
                                        <a href="{{ route('products.show', $product) }}" class="font-semibold text-orange-600 hover:text-orange-700">{{ $product->name }}</a>
                                        <div class="mt-1 text-xs text-slate-400">
                                            {{ $product->sku }}
                                            @if($product->brand) · {{ $product->brand }} @endif
                                            @if($product->size) · {{ $product->size }} @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">{{ $product->category?->name ?: 'Chưa phân loại' }}</td>
                                    <td class="px-5 py-4 text-slate-600">{{ $product->price_unit->label() }}</td>
                                    <td class="px-5 py-4 text-right font-medium text-slate-900">{{ number_format($product->retail_price, 0, ',', '.') }} đ</td>
                                    <td class="px-5 py-4 text-right">
                                        <span class="font-semibold {{ $product->isLowStock((int) $product->lots_sum_quantity) ? 'text-rose-600' : 'text-slate-900' }}">
                                            {{ number_format($product->lots_sum_quantity ?? 0) }}
                                        </span>
                                        <div class="text-xs text-slate-400">{{ $product->describeQty((int) ($product->lots_sum_quantity ?? 0)) }}</div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $product->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $product->is_active ? 'Đang bán' : 'Ngừng bán' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <a href="{{ route('products.edit', $product) }}" class="text-sm font-semibold text-slate-500 hover:text-orange-600">Sửa</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-14 text-center text-slate-500">
                                        <svg class="mx-auto h-12 w-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                        </svg>
                                        <p class="mt-2">Không tìm thấy sản phẩm phù hợp.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $products->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
