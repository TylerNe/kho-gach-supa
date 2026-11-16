@extends('layouts.app')
@section('title', ($kind === 'groups' ? 'Nhóm sản phẩm' : 'Thương hiệu').' | Quản lý kho gạch')
@section('content')
<x-app-shell>
    <div class="page-heading"><h1>{{ $kind === 'groups' ? 'Nhóm sản phẩm' : 'Thương hiệu' }}</h1><p>Tên không được trùng trong cùng cửa hàng.</p></div>
    @if(session('success'))<div class="ui-alert ui-alert--success mt-5" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="ui-alert ui-alert--error mt-5" role="alert">{{ $errors->first() }}</div>@endif
    <section class="welcome-panel">
        <form action="{{ route('catalog.names.store', $kind) }}" method="post" class="flex flex-wrap items-end gap-3">@csrf<label class="flex-1 min-w-48"><span class="ui-label">Tên mới</span><input class="ui-input" name="name" required maxlength="255"></label><button class="ui-button ui-button--primary">Tạo mới</button></form>
        <div class="grid gap-3 mt-6">
            @forelse($items as $item)
                <div class="border border-slate-200 rounded-md p-4 flex flex-wrap gap-3 items-end">
                    <form action="{{ route('catalog.names.update', [$kind, $item->id]) }}" method="post" class="flex flex-wrap items-end gap-3 flex-1">@csrf @method('PUT')<label class="flex-1 min-w-48"><span class="ui-label">Tên {{ $item->is_active ? '' : '(ngừng sử dụng)' }}</span><input class="ui-input" name="name" value="{{ $item->name }}" required maxlength="255"></label><button class="ui-button ui-button--secondary">Lưu tên</button></form>
                    @if($item->is_active)<form action="{{ route('catalog.names.destroy', [$kind, $item->id]) }}" method="post">@csrf @method('DELETE')<button class="ui-button ui-button--secondary">Ngừng sử dụng</button></form>@endif
                </div>
            @empty<p>Chưa có mục nào. Hãy tạo mục đầu tiên.</p>@endforelse
        </div>
        <a class="ui-button ui-button--secondary mt-6" href="{{ route('catalog.products.index') }}">Quay lại sản phẩm</a>
    </section>
</x-app-shell>
@endsection
