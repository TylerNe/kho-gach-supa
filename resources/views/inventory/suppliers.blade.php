@extends('layouts.app')
@section('title', 'Nhà cung cấp')
@section('content')
<x-app-shell>
    <div class="page-heading"><h1>Nhà cung cấp</h1><p>Quản lý đối tác cung cấp hàng trong cửa hàng.</p></div>
    @if(session('success'))<div class="ui-alert ui-alert--success mt-5" role="status">{{ session('success') }}</div>@endif
    <section class="welcome-panel">
        @can('manage-store')
        <form method="post" action="{{ route('inventory.suppliers.store') }}" class="grid gap-3 mb-6">@csrf
            <label class="ui-field"><span class="ui-label">Tên nhà cung cấp</span><input class="ui-input" name="name" value="{{ old('name') }}" required>@error('name')<span role="alert">{{ $message }}</span>@enderror</label>
            <label class="ui-field"><span class="ui-label">Điện thoại</span><input class="ui-input" name="phone" value="{{ old('phone') }}"></label>
            <label class="ui-field"><span class="ui-label">Địa chỉ</span><input class="ui-input" name="address" value="{{ old('address') }}"></label>
            <button class="ui-button ui-button--primary">Thêm nhà cung cấp</button>
        </form>
        @endcan
        <div class="grid gap-3">@forelse($suppliers as $supplier)
            <article class="border border-slate-200 rounded-md p-4"><h2 class="font-semibold">{{ $supplier->name }}</h2><p>{{ $supplier->is_active ? 'Đang hoạt động' : 'Đã vô hiệu hóa' }} · {{ $supplier->phone }}</p><p>{{ $supplier->address }}</p>
                @can('manage-store')<div class="flex flex-wrap gap-3 mt-3"><a class="ui-button ui-button--secondary" href="{{ route('inventory.suppliers.edit', $supplier->id) }}">Sửa</a>@if($supplier->is_active)<form method="post" action="{{ route('inventory.suppliers.destroy', $supplier->id) }}" onsubmit="return confirm('Vô hiệu hóa nhà cung cấp này?')">@csrf @method('DELETE')<button class="ui-button ui-button--secondary">Vô hiệu hóa</button></form>@endif</div>@endcan
            </article>
        @empty<p>Chưa có nhà cung cấp.</p>@endforelse</div>
        <div class="mt-5">{{ $suppliers->links() }}</div>
    </section>
</x-app-shell>
@endsection
