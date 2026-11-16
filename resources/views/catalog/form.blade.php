@extends('layouts.app')
@section('title', ($product ? 'Chỉnh sửa' : 'Thêm').' sản phẩm | Quản lý kho gạch')
@section('content')
<x-app-shell>
    <div class="page-heading"><h1>{{ $product ? 'Chỉnh sửa sản phẩm' : 'Thêm sản phẩm' }}</h1><p>Hệ số và giá bán được lưu theo sản phẩm; tồn kho và giá vốn do nghiệp vụ kho quản lý.</p></div>
    @if(session('success'))<div class="ui-alert ui-alert--success mt-5" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="ui-alert ui-alert--error mt-5" role="alert">Vui lòng kiểm tra các thông tin được đánh dấu.</div>@endif
    <section class="welcome-panel" x-data="catalogForm(@js(route('catalog.names.store', 'groups')), @js(old('product_group_id', $product->product_group_id ?? '')), @js(old('square_meters_per_piece', $product->square_meters_per_piece ?? '')), @js(old('pieces_per_box', $product->pieces_per_box ?? '')), @js(route('catalog.names.store', 'brands')), @js(old('brand_id', $product->brand_id ?? '')))" @keydown.escape.window="closeGroup(); closeBrand()">
        <form method="post" action="{{ $product ? route('catalog.products.update', $product->id) : route('catalog.products.store') }}" @submit="saving = true">
            @csrf @if($product) @method('PUT') @endif
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach(['sku' => 'SKU', 'barcode' => 'Barcode', 'name' => 'Tên sản phẩm', 'size' => 'Kích thước', 'color' => 'Màu', 'surface' => 'Bề mặt', 'material' => 'Chất liệu', 'origin' => 'Xuất xứ', 'square_meters_per_piece' => 'm² / viên', 'pieces_per_box' => 'Viên / thùng', 'sale_price' => 'Giá bán (₫)', 'minimum_stock' => 'Tồn tối thiểu (m²)'] as $field => $label)
                    <label class="ui-field"><span class="ui-label">{{ $label }}</span>@if($field === 'sale_price')<x-money-input name="sale_price" :value="old('sale_price', $product->sale_price ?? '0')" :scale="2" :required="true" />@else<input class="ui-input @error($field) ui-input--error @enderror" name="{{ $field }}" value="{{ old($field, $product->$field ?? ($field === 'minimum_stock' ? '0' : '')) }}" @if(in_array($field, ['sku', 'name', 'square_meters_per_piece', 'pieces_per_box', 'minimum_stock'])) required @endif @if(in_array($field, ['square_meters_per_piece', 'pieces_per_box', 'minimum_stock'])) inputmode="decimal" @endif @if($field === 'square_meters_per_piece') x-model="square" @elseif($field === 'pieces_per_box') x-model="pieces" @endif>@endif @error($field)<span class="ui-field-error" role="alert">{{ $message }}</span>@enderror</label>
                @endforeach
                <p class="md:col-span-2">m² / thùng: <strong x-text="perBox()">—</strong> <span class="text-sm">(tính từ hai hệ số, không nhập riêng)</span></p>
                <div><label for="product-group" class="ui-label">Nhóm</label><div class="flex gap-2"><select id="product-group" class="ui-input" name="product_group_id" x-model="group"><option value="">Không chọn</option>@foreach($groups as $group)<option value="{{ $group->id }}">{{ $group->name }}{{ $group->is_active ? '' : ' (ngừng dùng)' }}</option>@endforeach<template x-for="item in newGroups" :key="item.id"><option :value="item.id" x-text="item.name"></option></template></select><button type="button" class="ui-button ui-button--secondary whitespace-nowrap" @click="openGroup()">Tạo nhóm</button></div>@error('product_group_id')<p class="ui-field-error">{{ $message }}</p>@enderror</div>
                <div><label for="product-brand" class="ui-label">Thương hiệu</label><div class="flex gap-2"><select id="product-brand" name="brand_id" class="ui-input min-w-0" x-model="brand"><option value="">Không chọn</option>@foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id ?? '') == $brand->id)>{{ $brand->name }}{{ $brand->is_active ? '' : ' (ngừng dùng)' }}</option>@endforeach<template x-for="item in newBrands" :key="item.id"><option :value="item.id" x-text="item.name"></option></template></select><button type="button" class="ui-button ui-button--secondary whitespace-nowrap" @click="openBrand()">Tạo thương hiệu</button></div>@error('brand_id')<p class="ui-field-error">{{ $message }}</p>@enderror</div>
                <label><span class="ui-label">Trạng thái</span><select class="ui-input" name="is_active"><option value="1" @selected((string) old('is_active', isset($product) ? ($product->is_active ? '1' : '0') : '1') === '1')>Đang kinh doanh</option><option value="0" @selected((string) old('is_active', isset($product) ? ($product->is_active ? '1' : '0') : '1') === '0')>Ngừng kinh doanh</option></select></label>
                <label class="md:col-span-2"><span class="ui-label">Mô tả</span><textarea class="ui-input" name="description" rows="4">{{ old('description', $product->description ?? '') }}</textarea>@error('description')<span class="ui-field-error">{{ $message }}</span>@enderror</label>
            </div>
            <div class="flex gap-3 mt-6"><button class="ui-button ui-button--primary" type="submit" :disabled="saving" x-text="saving ? 'Đang lưu…' : 'Lưu sản phẩm'"></button><a href="{{ route('catalog.products.index') }}" class="ui-button ui-button--secondary">Quay lại</a></div>
        </form>
        <div x-cloak x-show="groupOpen" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="group-title" @click.self="closeGroup()">
            <div class="bg-white rounded-lg p-6 w-full max-w-md" @keydown.tab="trapFocus($event)">
                <h2 id="group-title" class="text-xl font-semibold">Tạo nhóm sản phẩm</h2>
                <label class="block mt-4"><span class="ui-label">Tên nhóm</span><input x-ref="groupName" x-model="groupName" class="ui-input" maxlength="255" @keydown.enter.prevent="createGroup()"></label>
                <p class="ui-field-error" role="alert" x-text="groupError"></p>
                <div class="flex gap-3 mt-5"><button class="ui-button ui-button--primary" type="button" @click="createGroup()" :disabled="groupLoading" x-text="groupLoading ? 'Đang tạo…' : 'Tạo nhóm'"></button><button class="ui-button ui-button--secondary" type="button" @click="closeGroup()">Hủy</button></div>
            </div>
        </div>
        <div x-cloak x-show="brandOpen" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="brand-title" @click.self="closeBrand()">
            <div class="bg-white rounded-lg p-6 w-full max-w-md" @keydown.tab="trapFocus($event)">
                <h2 id="brand-title" class="text-xl font-semibold">Tạo thương hiệu</h2>
                <label class="block mt-4"><span class="ui-label">Tên thương hiệu</span><input x-ref="brandName" x-model="brandName" class="ui-input" maxlength="255" @keydown.enter.prevent="createBrand()" aria-describedby="brand-create-error"></label>
                <p id="brand-create-error" class="ui-field-error" role="alert" x-text="brandError"></p>
                <div class="flex gap-3 mt-5"><button class="ui-button ui-button--primary" type="button" @click="createBrand()" :disabled="brandLoading" x-text="brandLoading ? 'Đang tạo…' : 'Tạo thương hiệu'"></button><button class="ui-button ui-button--secondary" type="button" @click="closeBrand()">Hủy</button></div>
            </div>
        </div>
    </section>
    @if($product)
    <section class="welcome-panel">
        <h2>Ảnh sản phẩm</h2><p>JPEG, PNG hoặc WebP, tối đa 5 MB mỗi ảnh.</p>
        @error('image')<p class="ui-field-error" role="alert">{{ $message }}</p>@enderror
        <form class="flex flex-wrap gap-3 items-end mt-4" method="post" enctype="multipart/form-data" action="{{ route('catalog.images.store', $product->id) }}" x-data="{ uploading: false }" @submit="uploading = true">@csrf
            <label><span class="ui-label">Chọn ảnh</span><input class="ui-input" type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label><button class="ui-button ui-button--primary" :disabled="uploading" x-text="uploading ? 'Đang tải…' : 'Tải ảnh lên'"></button>
        </form>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-5">
            @forelse($images as $image)
            <article class="border border-slate-200 rounded-md p-3">
                <img src="{{ route('catalog.images.show', [$product->id, $image->id]) }}" alt="Ảnh sản phẩm {{ $product->name }}" class="w-full aspect-square object-contain bg-slate-50" loading="lazy">
                <p class="font-semibold mt-2">{{ $image->is_primary ? 'Ảnh đại diện' : 'Ảnh sản phẩm' }}</p>
                <div class="flex flex-wrap gap-2 mt-3">
                    @if(!$image->is_primary)<form method="post" action="{{ route('catalog.images.primary', [$product->id, $image->id]) }}">@csrf<button class="ui-button ui-button--secondary">Chọn đại diện</button></form>@endif
                    @foreach(['up' => 'Lên', 'down' => 'Xuống'] as $direction => $label)<form method="post" action="{{ route('catalog.images.move', [$product->id, $image->id]) }}">@csrf<input type="hidden" name="direction" value="{{ $direction }}"><button class="ui-button ui-button--secondary">{{ $label }}</button></form>@endforeach
                    <form method="post" action="{{ route('catalog.images.destroy', [$product->id, $image->id]) }}" onsubmit="return confirm('Xóa ảnh này khỏi Storage?')">@csrf @method('DELETE')<button class="ui-button ui-button--secondary">Xóa ảnh</button></form>
                </div>
            </article>
            @empty<p>Chưa có ảnh sản phẩm.</p>@endforelse
        </div>
    </section>
    @else<p class="mt-5">Lưu sản phẩm trước khi thêm ảnh.</p>@endif
</x-app-shell>
@endsection
