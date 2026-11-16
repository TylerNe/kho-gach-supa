<x-app-layout>
    <x-slot name="header"><div><h2 class="text-xl font-semibold text-slate-900">Nhập kho</h2><p class="mt-1 text-sm text-slate-500">Ghi nhận hàng về kho và cập nhật tồn theo lô</p></div></x-slot>

    <div class="py-8"><div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
        @if($errors->any())<div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('inventory.receive.store') }}" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                @if($warehouses->isEmpty())
                    <div class="sm:col-span-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Chưa có kho hoạt động. Vui lòng tạo kho trước khi nhập hàng.</div>
                @else
                    <div class="sm:col-span-2"><label for="warehouse_id" class="mb-1 block text-sm font-medium text-slate-700">Kho nhập</label><select id="warehouse_id" name="warehouse_id" required class="w-full rounded-xl border-slate-300 focus:border-orange-500 focus:ring-orange-500">@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(old('warehouse_id', $warehouses->first()?->id) == $warehouse->id)>{{ $warehouse->name }}{{ $warehouse->is_default ? ' (Mặc định)' : '' }}</option>@endforeach</select></div>
                @endif
                <div class="sm:col-span-2"><label for="product_id" class="mb-1 block text-sm font-medium text-slate-700">Sản phẩm</label><select id="product_id" name="product_id" required class="w-full rounded-xl border-slate-300 focus:border-orange-500 focus:ring-orange-500"><option value="">-- Chọn sản phẩm --</option>@foreach($products as $product)<option value="{{ $product->id }}" data-pieces-per-box="{{ $product->pieces_per_box }}" data-m2-per-box="{{ $product->m2_per_box }}" @selected(old('product_id') == $product->id)>{{ $product->sku }} — {{ $product->name }}{{ $product->size ? ' · '.$product->size : '' }}</option>@endforeach</select></div>
                <div><label for="unit" class="mb-1 block text-sm font-medium text-slate-700">Đơn vị nhập</label><select id="unit" name="unit" required class="w-full rounded-xl border-slate-300 focus:border-orange-500 focus:ring-orange-500"><option value="piece" @selected(old('unit', 'piece') === 'piece')>Viên</option><option value="box" @selected(old('unit') === 'box')>Thùng</option><option value="m2" @selected(old('unit') === 'm2')>m²</option></select><p id="unit-help" class="mt-1 text-xs text-slate-500">Tồn kho vẫn được lưu theo viên.</p></div>
                <div><label for="quantity" class="mb-1 block text-sm font-medium text-slate-700">Số lượng <span id="quantity-label">(viên)</span></label><input id="quantity" name="quantity" type="number" min="0.0001" step="1" required value="{{ old('quantity') }}" class="w-full rounded-xl border-slate-300 focus:border-orange-500 focus:ring-orange-500"><p id="conversion-preview" class="mt-1 text-xs text-slate-500">Chọn sản phẩm để xem quy cách quy đổi.</p></div>
                <div><label for="unit_cost" class="mb-1 block text-sm font-medium text-slate-700">Giá vốn / <span id="cost-unit-label">viên</span> (nghìn đồng)</label><input id="unit_cost" name="unit_cost" type="number" min="0" step="0.01" required value="{{ old('unit_cost', 0) }}" class="w-full rounded-xl border-slate-300 focus:border-orange-500 focus:ring-orange-500"><p class="mt-1 text-xs text-slate-500">Nhập theo nghìn đồng: 100 = 100.000 VNĐ, 1000 = 1.000.000 VNĐ. Giá sẽ được quy đổi về giá vốn/viên.</p></div>
                <div><label for="lot_code" class="mb-1 block text-sm font-medium text-slate-700">Mã lô</label><input id="lot_code" name="lot_code" required maxlength="50" value="{{ old('lot_code', 'LO-'.now()->format('ymd')) }}" class="w-full rounded-xl border-slate-300 focus:border-orange-500 focus:ring-orange-500"></div>
                <div><label for="shade_code" class="mb-1 block text-sm font-medium text-slate-700">Sắc độ</label><input id="shade_code" name="shade_code" required maxlength="30" value="{{ old('shade_code', 'Mặc định') }}" class="w-full rounded-xl border-slate-300 focus:border-orange-500 focus:ring-orange-500"></div>
                <div><label for="caliber_code" class="mb-1 block text-sm font-medium text-slate-700">Calibre</label><input id="caliber_code" name="caliber_code" required maxlength="30" value="{{ old('caliber_code', 'Mặc định') }}" class="w-full rounded-xl border-slate-300 focus:border-orange-500 focus:ring-orange-500"></div>
                <div><label for="received_at" class="mb-1 block text-sm font-medium text-slate-700">Ngày nhập</label><input id="received_at" name="received_at" type="datetime-local" value="{{ old('received_at', now()->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border-slate-300 focus:border-orange-500 focus:ring-orange-500"></div>
                <div class="sm:col-span-2"><label for="note" class="mb-1 block text-sm font-medium text-slate-700">Ghi chú</label><textarea id="note" name="note" rows="3" maxlength="300" class="w-full rounded-xl border-slate-300 focus:border-orange-500 focus:ring-orange-500">{{ old('note') }}</textarea></div>
            </div>
            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5"><a href="{{ route('inventory.index') }}" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Hủy</a><button type="submit" class="rounded-xl bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">Lưu phiếu nhập</button></div>
        </form>
    </div></div>
    <script>
        const productSelect = document.getElementById('product_id');
        const unitSelect = document.getElementById('unit');
        const quantityInput = document.getElementById('quantity');
        const quantityLabel = document.getElementById('quantity-label');
        const costUnitLabel = document.getElementById('cost-unit-label');
        const preview = document.getElementById('conversion-preview');
        const unitLabels = { piece: 'viên', box: 'thùng', m2: 'm²' };

        function updateConversion() {
            const unit = unitSelect.value;
            const selected = productSelect.options[productSelect.selectedIndex];
            const piecesPerBox = selected?.dataset.piecesPerBox;
            const m2PerBox = selected?.dataset.m2PerBox;

            quantityLabel.textContent = `(${unitLabels[unit]})`;
            costUnitLabel.textContent = unitLabels[unit];
            quantityInput.step = unit === 'm2' ? '0.01' : '1';
            quantityInput.min = unit === 'm2' ? '0.01' : '1';

            if (!piecesPerBox || !m2PerBox) {
                preview.textContent = 'Chọn sản phẩm để xem quy cách quy đổi.';
                return;
            }
            preview.textContent = unit === 'box'
                ? `1 thùng = ${piecesPerBox} viên.`
                : unit === 'm2'
                    ? `1 thùng = ${piecesPerBox} viên · ${m2PerBox} m² (m² sẽ làm tròn lên thùng).`
                    : 'Tồn kho được ghi nhận đúng theo số viên.';
        }

        productSelect.addEventListener('change', updateConversion);
        unitSelect.addEventListener('change', updateConversion);
        updateConversion();
    </script>
</x-app-layout>