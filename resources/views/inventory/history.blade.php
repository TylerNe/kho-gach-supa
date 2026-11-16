@extends('layouts.app')
@section('title', 'Lịch sử tồn kho')
@section('content')
<x-app-shell>
    <div class="page-heading"><h1>Lịch sử {{ $product->name }}</h1><p>SKU: {{ $product->sku }}</p></div>
    <section class="welcome-panel"><a class="underline" href="{{ route('inventory.stock.index') }}">Quay lại tồn kho</a>
        <form method="get" class="flex flex-wrap gap-3 mt-5"><label class="ui-field"><span class="ui-label">Từ ngày</span><input class="ui-input" type="date" name="from" value="{{ request('from') }}"></label><label class="ui-field"><span class="ui-label">Đến ngày</span><input class="ui-input" type="date" name="to" value="{{ request('to') }}"></label><label class="ui-field"><span class="ui-label">Loại</span><select class="ui-input" name="type"><option value="">Tất cả</option><option value="purchase_in" @selected(request('type') === 'purchase_in')>Nhập hàng</option><option value="purchase_reversal" @selected(request('type') === 'purchase_reversal')>Đảo nhập</option></select></label><button class="ui-button ui-button--secondary">Lọc</button></form>
        <div class="grid gap-3 mt-5">@forelse($movements as $movement)<article class="border border-slate-200 rounded-md p-4"><h2 class="font-semibold">{{ $movement->movement_type === 'purchase_in' ? 'Nhập hàng' : 'Đảo nhập' }} · #{{ $movement->sequence_no }}</h2><p>{{ \Carbon\Carbon::parse($movement->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p><p>Thay đổi: {{ $movement->quantity_delta_m2 }} m² · Tồn sau: {{ $movement->quantity_after_m2 }} m²</p>@if($owner)<p>Thay đổi giá trị: {{ \App\Services\Inventory\Decimal::vnd((string) $movement->value_delta) }} · Giá trị sau: {{ \App\Services\Inventory\Decimal::vnd((string) $movement->value_after) }}</p>@endif<p>{{ $movement->reason }}</p></article>@empty<p>Không có biến động phù hợp.</p>@endforelse</div><div class="mt-5">{{ $movements->links() }}</div>
    </section>
</x-app-shell>
@endsection
