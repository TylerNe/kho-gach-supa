@csrf
<div class="grid gap-5 md:grid-cols-2">
    <div><label class="form-label">SKU *</label><input name="sku" value="{{ old('sku', $product->sku) }}" class="form-input" required>@error('sku')<p class="form-error">{{ $message }}</p>@enderror</div>
    <div><label class="form-label">Tên sản phẩm *</label><input name="name" value="{{ old('name', $product->name) }}" class="form-input" required>@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
    <div><label class="form-label">Nhóm sản phẩm</label><select name="category_id" class="form-input"><option value="">-- Chọn nhóm --</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></div>
    <div><label class="form-label">Thương hiệu</label><input name="brand" value="{{ old('brand', $product->brand) }}" class="form-input"></div>
    <div><label class="form-label">Kích thước</label><input name="size" value="{{ old('size', $product->size) }}" placeholder="Ví dụ: 60x60" class="form-input"></div>
    <div><label class="form-label">Màu sắc</label><input name="color" value="{{ old('color', $product->color) }}" class="form-input"></div>
    <div><label class="form-label">Chất liệu</label><input name="material" value="{{ old('material', $product->material) }}" class="form-input"></div>
    <div><label class="form-label">Bề mặt</label><input name="surface" value="{{ old('surface', $product->surface) }}" class="form-input"></div>
    <div><label class="form-label">Số viên / thùng *</label><input type="number" min="1" name="pieces_per_box" value="{{ old('pieces_per_box', $product->pieces_per_box) }}" class="form-input" required></div>
    <div><label class="form-label">m² / thùng *</label><input type="number" step="0.0001" min="0.0001" name="m2_per_box" value="{{ old('m2_per_box', $product->m2_per_box) }}" class="form-input" required></div>
    <div><label class="form-label">Đơn vị giá *</label><select name="price_unit" class="form-input">@foreach($units as $value => $label)<option value="{{ $value }}" @selected(old('price_unit', $product->price_unit?->value) === $value)>{{ $label }}</option>@endforeach</select></div>
    <div><label class="form-label">Tồn tối thiểu (viên)</label><input type="number" min="0" name="min_stock" value="{{ old('min_stock', $product->min_stock ?? 0) }}" class="form-input"></div>
    <div><label class="form-label">Giá vốn tham chiếu</label><input type="number" step="0.01" min="0" name="reference_cost" value="{{ old('reference_cost', $product->reference_cost ?? 0) }}" class="form-input"></div>
    <div><label class="form-label">Giá bán lẻ *</label><input type="number" step="0.01" min="0" name="retail_price" value="{{ old('retail_price', $product->retail_price ?? 0) }}" class="form-input" required></div>
    <div><label class="form-label">Giá bán sỉ *</label><input type="number" step="0.01" min="0" name="wholesale_price" value="{{ old('wholesale_price', $product->wholesale_price ?? 0) }}" class="form-input" required></div>
    <div class="md:col-span-2"><label class="form-label">Ghi chú</label><textarea name="notes" rows="3" class="form-input">{{ old('notes', $product->notes) }}</textarea></div>
    <label class="flex items-center gap-3 text-sm text-slate-700 md:col-span-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active)) class="rounded border-slate-300 text-orange-600 focus:ring-orange-500"> Đang kinh doanh</label>
</div>

@include('products.image-upload')

<div class="mt-8 flex justify-end gap-3"><a href="{{ $product->exists ? route('products.show', $product) : route('products.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Hủy</a><button class="rounded-xl bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">{{ $product->exists ? 'Lưu thay đổi' : 'Tạo sản phẩm' }}</button></div>