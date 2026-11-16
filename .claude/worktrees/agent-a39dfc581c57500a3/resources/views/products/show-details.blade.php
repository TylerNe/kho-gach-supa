{{-- Product Details --}}
<div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 px-5 py-4">
        <h3 class="font-semibold text-slate-900">Thông tin chi tiết</h3>
    </div>
    <div class="grid gap-x-8 gap-y-4 px-5 py-6 sm:grid-cols-2">
        <div>
            <span class="text-sm text-slate-600">Nhóm sản phẩm</span>
            <p class="mt-1 font-medium">{{ $product->category?->name ?? 'Chưa phân nhóm' }}</p>
        </div>
        <div>
            <span class="text-sm text-slate-600">Thương hiệu</span>
            <p class="mt-1 font-medium">{{ $product->brand ?: '—' }}</p>
        </div>
        <div>
            <span class="text-sm text-slate-600">Màu sắc</span>
            <p class="mt-1 font-medium">{{ $product->color ?: '—' }}</p>
        </div>
        <div>
            <span class="text-sm text-slate-600">Chất liệu</span>
            <p class="mt-1 font-medium">{{ $product->material ?: '—' }}</p>
        </div>
        <div>
            <span class="text-sm text-slate-600">Bề mặt</span>
            <p class="mt-1 font-medium">{{ $product->surface ?: '—' }}</p>
        </div>
        <div>
            <span class="text-sm text-slate-600">Quy cách</span>
            <p class="mt-1 font-medium">{{ $product->pieces_per_box }} viên / thùng · {{ $product->m2_per_box }} m²</p>
        </div>
    </div>
    @if($product->notes)
        <div class="border-t border-slate-100 px-5 py-4">
            <span class="text-sm text-slate-600">Ghi chú</span>
            <p class="mt-1">{{ $product->notes }}</p>
        </div>
    @endif
</div>
