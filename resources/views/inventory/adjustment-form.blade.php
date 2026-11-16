@extends('layouts.app')
@section('title', $adjustment ? 'Sửa phiếu điều chỉnh' : 'Tạo phiếu điều chỉnh')
@section('content')
<x-app-shell>
    <div class="page-heading"><h1>{{ $adjustment ? 'Sửa phiếu nháp' : 'Tạo phiếu điều chỉnh' }}</h1><p>Nhập theo m². Phiếu đã chốt không thể sửa hoặc hủy; sửa sai bằng phiếu điều chỉnh mới.</p></div>
    <section class="welcome-panel">
        @if($errors->any())<div class="ui-alert mb-5" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <form method="post" action="{{ $adjustment ? route('inventory.adjustments.update', $adjustment->id) : route('inventory.adjustments.store') }}" class="grid gap-5" x-data="{ saving: false }" @submit="saving = true">
            @csrf @if($adjustment) @method('PUT') @endif
            <label class="ui-field" for="adjustment-type"><span class="ui-label">Loại điều chỉnh *</span><select id="adjustment-type" class="ui-input" name="adjustment_type" required aria-describedby="type-help">@foreach(\App\Services\Inventory\Adjustments::TYPES as $value => $label)<option value="{{ $value }}" @selected(old('adjustment_type', $adjustment->adjustment_type ?? 'increase') === $value)>{{ $label }}</option>@endforeach</select><small id="type-help">Tồn đầu kỳ chỉ dành cho sản phẩm chưa từng có biến động. Muốn đổi loại phiếu có dòng, hãy bỏ các dòng trước.</small></label>
            <label class="ui-field" for="adjustment-reason"><span class="ui-label">Lý do *</span><textarea id="adjustment-reason" class="ui-input" name="reason" maxlength="5000" required aria-describedby="reason-error">{{ old('reason', $adjustment->reason ?? '') }}</textarea>@error('reason')<span id="reason-error" class="ui-field-error" role="alert">{{ $message }}</span>@enderror</label>
            <div class="flex flex-wrap gap-3"><button class="ui-button ui-button--primary min-h-11" :disabled="saving" x-text="saving ? 'Đang lưu…' : 'Lưu phiếu nháp'">Lưu phiếu nháp</button><a class="ui-button ui-button--secondary min-h-11" href="{{ $adjustment ? route('inventory.adjustments.show', $adjustment->id) : route('inventory.adjustments.index') }}">Quay lại</a></div>
        </form>
    </section>
</x-app-shell>
@endsection
