@extends('layouts.app')
@section('title', 'Chi tiết điều chỉnh tồn')
@section('content')
<x-app-shell>
    @php($inbound = in_array($adjustment->adjustment_type, ['opening', 'increase'], true))
    @php($draft = $adjustment->status === 'draft' && isset(\App\Services\Inventory\Adjustments::TYPES[$adjustment->adjustment_type]))
    <div class="page-heading"><h1>{{ \App\Services\Inventory\Adjustments::TYPES[$adjustment->adjustment_type] ?? 'Điều chỉnh kiểm kê' }}</h1><p>{{ ['draft' => 'Nháp', 'confirmed' => 'Đã chốt', 'cancelled' => 'Đã hủy'][$adjustment->status] }} · {{ \Carbon\Carbon::parse($adjustment->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p></div>
    @if(session('success'))<div class="ui-alert ui-alert--success mt-5" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="ui-alert mt-5" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <section class="welcome-panel">
        <div class="flex flex-wrap gap-3"><a class="ui-button ui-button--secondary min-h-11" href="{{ route('inventory.adjustments.index') }}">Danh sách phiếu</a>@if($draft)<a class="ui-button ui-button--secondary min-h-11" href="{{ route('inventory.adjustments.edit', $adjustment->id) }}">Sửa thông tin</a>@endif</div>
        <p class="mt-5 break-words"><strong>Lý do:</strong> {{ $adjustment->reason }}</p>
        @if($adjustment->status === 'cancelled')<p class="mt-3 break-words">Lý do hủy: {{ $adjustment->cancellation_reason }}</p>@endif
        <div class="grid gap-3 mt-5">@forelse($lines as $line)
            <article class="border border-slate-200 rounded-md p-4 min-w-0"><h2 class="font-semibold break-words">{{ $line->name }} · {{ $line->sku }}</h2>
                <p class="tabular-nums">{{ $line->direction === 'in' ? 'Tăng' : 'Giảm' }} {{ \App\Services\Inventory\Decimal::round((string) $line->quantity_m2, 4) }} m²</p>
                <p>{{ $line->direction === 'out' ? 'Giảm theo tỷ lệ giá trị/tồn chính xác tại thời điểm chốt.' : ($line->unit_cost === null ? 'Dùng giá bình quân tại thời điểm chốt (phải có tồn).' : 'Giá nhập tay: '.\App\Services\Inventory\Decimal::vnd((string) $line->unit_cost).' / m²') }}</p>
                @if($line->zero_cost_confirmed)<p>Đã xác nhận cho phép giá vốn 0.</p>@endif
                @if($draft)<form method="post" action="{{ route('inventory.adjustments.line.destroy', [$adjustment->id, $line->id]) }}" class="mt-3">@csrf @method('DELETE')<button class="ui-button ui-button--secondary min-h-11">Bỏ dòng nháp</button></form>@endif
            </article>
        @empty<p>Chưa có dòng điều chỉnh.</p>@endforelse</div>
        @if($draft)
            <form method="post" action="{{ route('inventory.adjustments.line', $adjustment->id) }}" class="grid gap-4 mt-6" x-data="{ saving: false }" @submit="saving = true">
                @csrf
                <h2 class="font-semibold">Thêm hoặc cập nhật dòng</h2><p>Chọn lại sản phẩm để thay số lượng/giá của dòng đã có. Nháp chưa ảnh hưởng tồn.</p>
                <label class="ui-field" for="adjustment-product"><span class="ui-label">Sản phẩm *</span><select id="adjustment-product" class="ui-input" name="product_id" required><option value="">Chọn sản phẩm</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected(old('product_id') === $product->id)>{{ $product->sku }} · {{ $product->name }}</option>@endforeach</select>@error('product_id')<span class="ui-field-error" role="alert">{{ $message }}</span>@enderror</label>
                <label class="ui-field" for="adjustment-quantity"><span class="ui-label">Số lượng m² *</span><input id="adjustment-quantity" class="ui-input text-base" name="quantity_m2" inputmode="decimal" value="{{ old('quantity_m2') }}" required aria-describedby="quantity-help"><small id="quantity-help">Lớn hơn 0, tối đa 4 chữ số lẻ; dấu chấm thập phân, không dấu phẩy.</small>@error('quantity_m2')<span class="ui-field-error" role="alert">{{ $message }}</span>@enderror</label>
                @if($inbound)
                    <label class="ui-field"><span class="ui-label">Giá vốn theo m² (₫)</span><x-money-input name="unit_cost" :value="old('unit_cost', '')" :scale="8" /><small>Tối đa 8 chữ số lẻ. Để trống để dùng bình quân; nếu chưa có tồn thì phải nhập giá.</small>@error('unit_cost')<span class="ui-field-error" role="alert">{{ $message }}</span>@enderror</label>
                    <label class="flex items-center gap-3 min-h-11"><input type="checkbox" name="zero_cost_confirmed" value="1" @checked(old('zero_cost_confirmed'))><span>Tôi xác nhận cho phép giá vốn bằng 0, kể cả giá bình quân bằng 0.</span></label>
                @else<p>Giá trị giảm được tính theo tỷ lệ giá trị tồn/lượng tồn. Giảm hết sẽ lấy toàn bộ giá trị còn lại.</p>@endif
                <button class="ui-button ui-button--secondary min-h-11" :disabled="saving" x-text="saving ? 'Đang lưu…' : 'Lưu dòng hàng'">Lưu dòng hàng</button>
            </form>
            <form method="post" action="{{ route('inventory.adjustments.confirm', $adjustment->id) }}" class="mt-6" x-data="{ saving: false }" @submit="if (!confirm('Chốt phiếu và thay đổi tồn kho? Phiếu đã chốt không thể sửa hoặc hủy.')) { $event.preventDefault(); return; } saving = true">
                @csrf<input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}"><input type="hidden" name="baseline" value="{{ $baseline }}"><button class="ui-button ui-button--primary min-h-11" :disabled="saving" x-text="saving ? 'Đang chốt…' : 'Chốt điều chỉnh kho'">Chốt điều chỉnh kho</button>
            </form>
            <details class="mt-6"><summary class="cursor-pointer py-3">Hủy phiếu nháp</summary><form method="post" action="{{ route('inventory.adjustments.cancel', $adjustment->id) }}" class="grid gap-3" onsubmit="return confirm('Hủy phiếu nháp này?')">@csrf<input type="hidden" name="idempotency_key" value="{{ $cancellationKey }}"><label class="ui-field"><span class="ui-label">Lý do hủy *</span><textarea class="ui-input" name="reason" maxlength="5000" required>{{ old('reason') }}</textarea></label><button class="ui-button ui-button--secondary min-h-11">Hủy nháp (không đổi tồn)</button></form></details>
        @else<p class="mt-5">Phiếu này chỉ đọc. Nếu cần sửa sai tồn đã chốt, hãy tạo một phiếu điều chỉnh mới có lý do.</p>@endif
    </section>
</x-app-shell>
@endsection
