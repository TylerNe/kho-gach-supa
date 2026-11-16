@extends('layouts.app')
@section('title', 'Chi tiết phiếu nhập')
@section('content')
<x-app-shell>
    <div class="page-heading"><h1>Phiếu nhập {{ $receipt->receipt_number }}</h1><p>{{ \Carbon\Carbon::parse($receipt->receipt_date)->format('d/m/Y') }} · {{ ['draft' => 'Nháp', 'confirmed' => 'Đã xác nhận', 'cancelled' => 'Đã hủy'][$receipt->status] }}</p></div>
    @if(session('success'))<div class="ui-alert ui-alert--success mt-5" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="ui-alert mt-5" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <section class="welcome-panel">
        <div class="flex flex-wrap gap-3"><a class="ui-button ui-button--secondary" href="{{ route('inventory.receipts.index') }}">Danh sách phiếu</a>@if($receipt->status === 'draft')<a class="ui-button ui-button--secondary" href="{{ route('inventory.receipts.edit', $receipt->id) }}">Sửa thông tin</a><form method="post" action="{{ route('inventory.receipts.destroy', $receipt->id) }}" onsubmit="return confirm('Xóa phiếu nháp này?')">@csrf @method('DELETE')<button class="ui-button ui-button--secondary">Xóa nháp</button></form>@endif</div>
        <div class="grid gap-3 mt-5">@forelse($lines as $line)
            <article class="border border-slate-200 rounded-md p-4"><h2 class="font-semibold">{{ $products->firstWhere('id', $line->product_id)->name ?? $line->product_id }}</h2><p>{{ $line->quantity }} {{ ['box' => 'thùng', 'piece' => 'viên', 'm2' => 'm²'][$line->unit] }} · {{ $line->quantity_m2 }} m²</p><p>{{ $line->lot_color_note }}</p>@if($owner)<p>Đơn giá: {{ $line->unit_price !== null ? \App\Services\Inventory\Decimal::vnd((string) $line->unit_price) : 'Chưa nhập' }} · Thành tiền: {{ $line->line_amount !== null ? \App\Services\Inventory\Decimal::vnd((string) $line->line_amount) : 'Chưa có' }}</p>@endif
                @if($receipt->status === 'draft')<form method="post" action="{{ route('inventory.receipts.line.destroy', [$receipt->id, $line->id]) }}">@csrf @method('DELETE')<button class="ui-button ui-button--secondary mt-2">Bỏ dòng</button></form>@endif
            </article>
        @empty<p>Phiếu chưa có dòng hàng.</p>@endforelse</div>
        @if($owner && $receipt->status === 'draft')<form method="post" action="{{ route('inventory.receipts.confirm', $receipt->id) }}" class="mt-5" onsubmit="return confirm('Xác nhận phiếu và nhập kho?')">@csrf<input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><button class="ui-button ui-button--primary">Xác nhận nhập kho</button></form>@endif
        @if($owner && in_array($receipt->status, ['draft', 'confirmed'], true))<form method="post" action="{{ route('inventory.receipts.cancel', $receipt->id) }}" class="grid gap-3 mt-5" onsubmit="return confirm('Hủy phiếu nhập này?')">@csrf<input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><label class="ui-field"><span class="ui-label">Lý do hủy</span><textarea class="ui-input" name="reason" required>{{ old('reason') }}</textarea></label><button class="ui-button ui-button--secondary">Hủy phiếu</button></form>@endif
        @if($receipt->status === 'draft')<form method="post" action="{{ route('inventory.receipts.line', $receipt->id) }}" class="grid gap-3 mt-6">@csrf
            <h2 class="font-semibold">Thêm hoặc sửa dòng hàng</h2><p>Chọn lại sản phẩm để cập nhật dòng hiện có.</p>
            <label class="ui-field"><span class="ui-label">Sản phẩm</span><select class="ui-input" name="product_id" required><option value="">Chọn sản phẩm</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected(old('product_id') === $product->id)>{{ $product->name }}</option>@endforeach</select></label>
            <label class="ui-field"><span class="ui-label">Số lượng</span><input class="ui-input" name="quantity" inputmode="decimal" value="{{ old('quantity') }}" required><small>Tối đa 4 chữ số thập phân.</small></label>
            <label class="ui-field"><span class="ui-label">Đơn vị</span><select class="ui-input" name="unit"><option value="box">Thùng</option><option value="piece">Viên</option><option value="m2">m²</option></select></label>
            @if($owner)<label class="ui-field"><span class="ui-label">Đơn giá theo đơn vị nhập (₫)</span><x-money-input name="unit_price" :value="old('unit_price', '')" :scale="8" /><small>Tối đa 8 chữ số thập phân, có thể nhập sau.</small>@error('unit_price')<span class="ui-field-error" role="alert">{{ $message }}</span>@enderror</label>@endif
            <label class="ui-field"><span class="ui-label">Ghi chú lô/màu</span><input class="ui-input" name="lot_color_note" value="{{ old('lot_color_note') }}"></label>
            <button class="ui-button ui-button--primary">Lưu dòng hàng</button>
        </form>@endif
    </section>
</x-app-shell>
@endsection
