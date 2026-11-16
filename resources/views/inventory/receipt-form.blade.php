@extends('layouts.app')
@section('title', $receipt ? 'Sửa phiếu nhập' : 'Tạo phiếu nhập')
@section('content')
<x-app-shell>
    <div class="page-heading"><h1>{{ $receipt ? 'Sửa phiếu nhập' : 'Tạo phiếu nhập nháp' }}</h1></div>
    <section class="welcome-panel"><form method="post" action="{{ $receipt ? route('inventory.receipts.update', $receipt->id) : route('inventory.receipts.store') }}" class="grid gap-3">@csrf @if($receipt) @method('PUT') @endif
        <label class="ui-field"><span class="ui-label">Nhà cung cấp</span><select class="ui-input" name="supplier_id" required><option value="">Chọn nhà cung cấp</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected(old('supplier_id', $receipt->supplier_id ?? '') === $supplier->id)>{{ $supplier->name }}</option>@endforeach</select>@error('supplier_id')<span role="alert">{{ $message }}</span>@enderror</label>
        <label class="ui-field"><span class="ui-label">Ngày nhập</span><input class="ui-input" type="date" name="receipt_date" value="{{ old('receipt_date', $receipt->receipt_date ?? now()->format('Y-m-d')) }}" required>@error('receipt_date')<span role="alert">{{ $message }}</span>@enderror</label>
        <label class="ui-field"><span class="ui-label">Ghi chú</span><textarea class="ui-input" name="notes">{{ old('notes', $receipt->notes ?? '') }}</textarea></label>
        <div class="flex gap-3"><button class="ui-button ui-button--primary">Lưu phiếu</button><a class="ui-button ui-button--secondary" href="{{ route('inventory.receipts.index') }}">Quay lại</a></div>
    </form></section>
</x-app-shell>
@endsection
