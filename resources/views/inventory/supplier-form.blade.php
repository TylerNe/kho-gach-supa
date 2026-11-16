@extends('layouts.app')
@section('title', 'Sửa nhà cung cấp')
@section('content')
<x-app-shell>
    <div class="page-heading"><h1>Sửa nhà cung cấp</h1></div>
    <section class="welcome-panel"><form method="post" action="{{ route('inventory.suppliers.update', $supplier->id) }}" class="grid gap-3">@csrf @method('PUT')
        <label class="ui-field"><span class="ui-label">Tên nhà cung cấp</span><input class="ui-input" name="name" value="{{ old('name', $supplier->name) }}" required>@error('name')<span role="alert">{{ $message }}</span>@enderror</label>
        <label class="ui-field"><span class="ui-label">Điện thoại</span><input class="ui-input" name="phone" value="{{ old('phone', $supplier->phone) }}"></label>
        <label class="ui-field"><span class="ui-label">Địa chỉ</span><input class="ui-input" name="address" value="{{ old('address', $supplier->address) }}"></label>
        <div class="flex gap-3"><button class="ui-button ui-button--primary">Lưu</button><a class="ui-button ui-button--secondary" href="{{ route('inventory.suppliers.index') }}">Quay lại</a></div>
    </form></section>
</x-app-shell>
@endsection
