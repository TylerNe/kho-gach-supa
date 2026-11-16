@extends('layouts.app')
@section('title', 'Sản phẩm | Quản lý kho gạch')
@section('content')
<x-app-shell>
    <div class="page-heading flex flex-wrap items-start justify-between gap-4">
        <div><h1>Sản phẩm</h1><p>Tìm kiếm và quản lý danh mục gạch.</p></div>
        @can('manage-store')<a class="ui-button ui-button--primary" href="{{ route('catalog.products.create') }}">Thêm sản phẩm</a>@endcan
    </div>
    @if(session('success'))<div class="ui-alert ui-alert--success mt-5" role="status">{{ session('success') }}</div>@endif
    <section class="welcome-panel">
        <form method="get" class="flex flex-wrap items-end gap-3">
            <label class="ui-field flex-1 min-w-48"><span class="ui-label">Tìm sản phẩm</span><input class="ui-input" name="q" value="{{ request('q') }}" placeholder="Tên, SKU hoặc barcode"></label>
            <label class="ui-field"><span class="ui-label">Nhóm</span><select class="ui-input" name="group"><option value="">Tất cả</option>@foreach($groups as $group)<option value="{{ $group->id }}" @selected(request('group') === $group->id)>{{ $group->name }}</option>@endforeach</select></label>
            <label class="ui-field"><span class="ui-label">Thương hiệu</span><select class="ui-input" name="brand"><option value="">Tất cả</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(request('brand') === $brand->id)>{{ $brand->name }}</option>@endforeach</select></label>
            <label class="ui-field"><span class="ui-label">Trạng thái</span><select class="ui-input" name="status"><option value="">Tất cả</option><option value="1" @selected(request('status') === '1')>Đang kinh doanh</option><option value="0" @selected(request('status') === '0')>Ngừng kinh doanh</option></select></label>
            <button class="ui-button ui-button--secondary">Lọc</button>
        </form>
        @can('manage-store')<div class="flex flex-wrap gap-4 mt-5 text-sm"><a class="underline" href="{{ route('catalog.names.index', 'groups') }}">Quản lý nhóm</a><a class="underline" href="{{ route('catalog.names.index', 'brands') }}">Quản lý thương hiệu</a></div>@endcan
        <div class="mt-6 grid gap-3">
            @forelse($products as $product)
                <article class="border border-slate-200 rounded-md p-4 flex flex-wrap justify-between gap-3">
                    <div><h2 class="font-semibold">{{ $product->name }}</h2><p class="text-sm">SKU: {{ $product->sku }} · {{ $product->is_active ? 'Đang kinh doanh' : 'Ngừng kinh doanh' }}</p></div>
                    @can('manage-store')<a class="ui-button ui-button--secondary" href="{{ route('catalog.products.edit', $product->id) }}">Chỉnh sửa</a>@endcan
                </article>
            @empty<p>Không có sản phẩm phù hợp. Hãy thay đổi bộ lọc hoặc thêm sản phẩm.</p>@endforelse
        </div>
        <div class="mt-5">{{ $products->links() }}</div>
    </section>
</x-app-shell>
@endsection
