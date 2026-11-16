@extends('layouts.app')
@section('title', 'Tồn kho')
@section('content')
<x-app-shell>
    <div class="page-heading"><h1>Tồn kho</h1><p>Số lượng theo sổ biến động, tính bằng m².</p></div>
    <section class="welcome-panel"><div class="grid gap-3">@forelse($products as $product)
        <article class="border border-slate-200 rounded-md p-4"><h2 class="font-semibold"><a class="underline" href="{{ route('inventory.stock.history', $product->id) }}">{{ $product->name }}</a></h2><p>SKU: {{ $product->sku }}</p><p>Tồn: {{ $product->quantity_after_m2 ?? '0' }} m²</p>
            @if(bccomp((string) ($product->quantity_after_m2 ?? '0'), (string) $product->minimum_stock, 16) < 0)<p class="font-semibold text-red-700">Dưới mức tồn tối thiểu</p>@endif
            @if($owner)<p>Giá vốn bình quân: {{ \App\Services\Inventory\Decimal::vnd((string) ($product->average_cost_after ?? '0')) }}/m²</p><p>Giá trị tồn: {{ \App\Services\Inventory\Decimal::vnd((string) ($product->value_after ?? '0')) }}</p>@endif
        </article>
    @empty<p>Chưa có sản phẩm.</p>@endforelse</div><div class="mt-5">{{ $products->links() }}</div></section>
</x-app-shell>
@endsection
